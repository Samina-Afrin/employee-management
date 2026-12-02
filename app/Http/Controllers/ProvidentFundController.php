<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\ProvidentFundAccount;
use App\Models\ProvidentFundSetting;
use App\Models\ProvidentFundTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProvidentFundController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');
        $status = $request->get('status');

        $providentFunds = ProvidentFundAccount::with('employee')
            ->when($search, function ($q) use ($search) {
                $q->whereHas('employee', function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('provident-fund.index', compact('providentFunds', 'search', 'status'));
    }

    public function create()
    {
        $employees = Employee::whereDoesntHave('providentFundAccount')
            ->orderBy('name')
            ->get();

        return view('provident-fund.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id|unique:provident_fund_accounts,employee_id',
            'month'       => 'required|date_format:Y-m',
        ]);

        $setting = ProvidentFundSetting::activeOrCreate();

        $employee = Employee::findOrFail($data['employee_id']);

        if (isset($employee->status) && (int) $employee->status !== 1) {
            return back()->withInput()->with('error', 'Inactive employee cannot have an active contribution.');
        }

        $basic  = (float) ($employee->monthly_salary ?? 0);
        $empPct = (float) ($setting->employee_contribution_percent ?? 0);
        $comPct = (float) ($setting->company_contribution_percent ?? 0);
        $intPct = (float) ($setting->interest_rate ?? $setting->interest_percent ?? 0);

        $empAmt     = round($basic * $empPct / 100, 2);
        $comAmt     = round($basic * $comPct / 100, 2);
        $intAmt     = round(($empAmt + $comAmt) * $intPct / 100, 2);
        $grandTotal = round($empAmt + $comAmt + $intAmt, 2);

        DB::transaction(function () use ($employee, $data, $basic, $empAmt, $comAmt, $intAmt, $grandTotal) {
            $account = ProvidentFundAccount::create([
                'employee_id'    => $employee->id,
                'status'         => 'active',
                'employee_total' => $empAmt,
                'company_total'  => $comAmt,
                'interest_total' => $intAmt,
                'grand_total'    => $grandTotal,
            ]);

            ProvidentFundTransaction::create([
                'provident_fund_account_id' => $account->id,
                'employee_id'               => $employee->id,
                'month'                     => $data['month'],
                'basic_salary'              => $basic,
                'employee_amount'           => $empAmt,
                'company_amount'            => $comAmt,
                'interest_amount'           => $intAmt,
                'type'                      => 'monthly',
                'note'                      => 'Opening contribution for ' . $data['month'],
            ]);
        });

        return redirect()->route('provident-fund.index')
            ->with('success', "Provident Fund account created and contribution added for {$data['month']}.");
    }

    public function show(ProvidentFundAccount $providentFund)
    {
        $providentFund->load([
            'employee',
            'transactions' => function ($q) {
                $q->orderByDesc('created_at');
            },
        ]);

        return view('provident-fund.show', compact('providentFund'));
    }

    public function edit(ProvidentFundAccount $providentFund)
    {
        $providentFund->load('employee');

        return view('provident-fund.edit', compact('providentFund'));
    }

    public function update(Request $request, ProvidentFundAccount $providentFund)
    {
        $data = $request->validate([
            'settlement_note' => 'nullable|string|max:500',
        ]);

        $providentFund->update([
            'settlement_note' => $data['settlement_note'] ?? null,
        ]);

        return redirect()->route('provident-fund.show', $providentFund->id)
            ->with('success', 'Provident Fund account updated.');
    }

    public function destroy(ProvidentFundAccount $providentFund)
    {
        if ($providentFund->status === 'settled') {
            return back()->with('error', 'Settled account cannot be deleted.');
        }

        DB::transaction(function () use ($providentFund) {
            $providentFund->transactions()->delete();
            $providentFund->delete();
        });

        return redirect()->route('provident-fund.index')
            ->with('success', 'Provident Fund account deleted.');
    }

    public function monthlyContribution(Request $request)
    {
        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'month'       => 'required|date_format:Y-m',
        ]);

        $setting = ProvidentFundSetting::activeOrCreate();

        $employee = Employee::findOrFail($data['employee_id']);

        // status integer (1 = active)
        if (isset($employee->status) && (int) $employee->status !== 1) {
            return back()->with('error', 'Inactive employee cannot contribute.');
        }

        $account = ProvidentFundAccount::firstOrCreate(
            ['employee_id' => $employee->id],
            [
                'status'         => 'active',
                'employee_total' => 0,
                'company_total'  => 0,
                'interest_total' => 0,
                'grand_total'    => 0,
            ]
        );

        if ($account->status === 'settled') {
            return back()->with('error', 'This account is already settled.');
        }

        $exists = ProvidentFundTransaction::where('employee_id', $employee->id)
            ->where('month', $data['month'])
            ->where('type', 'monthly')
            ->exists();

        if ($exists) {
            return back()->with('error', 'Contribution already exists for this month.');
        }

        $basic  = (float) ($employee->monthly_salary ?? 0);
        $empPct = (float) ($setting->employee_contribution_percent ?? 0);
        $comPct = (float) ($setting->company_contribution_percent ?? 0);
        $intPct = (float) ($setting->interest_rate ?? $setting->interest_percent ?? 0);

        $empAmt     = round($basic * $empPct / 100, 2);
        $comAmt     = round($basic * $comPct / 100, 2);
        $intAmt     = round(($empAmt + $comAmt) * $intPct / 100, 2);
        $totalAdded = round($empAmt + $comAmt + $intAmt, 2);

        DB::transaction(function () use ($account, $employee, $data, $basic, $empAmt, $comAmt, $intAmt, $totalAdded) {
            ProvidentFundTransaction::create([
                'provident_fund_account_id' => $account->id,
                'employee_id'               => $employee->id,
                'month'                     => $data['month'],
                'basic_salary'              => $basic,
                'employee_amount'           => $empAmt,
                'company_amount'            => $comAmt,
                'interest_amount'           => $intAmt,
                'type'                      => 'monthly',
            ]);

            $account->increment('employee_total', $empAmt);
            $account->increment('company_total', $comAmt);
            $account->increment('interest_total', $intAmt);
            $account->increment('grand_total', $totalAdded);
        });

        return redirect()->route('provident-fund.show', $account->id)
            ->with('success', "Contribution added for {$data['month']}.");
    }

    public function settle(Request $request, ProvidentFundAccount $providentFund)
    {
        if ($providentFund->status === 'settled') {
            return back()->with('error', 'Already settled.');
        }

        $data = $request->validate([
            'settled_amount'  => 'required|numeric|min:0',
            'settlement_note' => 'nullable|string|max:500',
        ]);

        $noteText = 'Settlement paid: ' . number_format((float) $data['settled_amount'], 2);
        if (!empty($data['settlement_note'])) {
            $noteText .= ' (' . $data['settlement_note'] . ')';
        }

        DB::transaction(function () use ($providentFund, $data, $noteText) {
            ProvidentFundTransaction::create([
                'provident_fund_account_id' => $providentFund->id,
                'employee_id'               => $providentFund->employee_id,
                'month'                     => now()->format('Y-m'),
                'basic_salary'              => 0,
                'employee_amount'           => 0,
                'company_amount'            => 0,
                'interest_amount'           => 0,
                'type'                      => 'settlement',
                'note'                      => $noteText,
            ]);

            $providentFund->update([
                'status'          => 'settled',
                'settled_at'      => now(),
                'settled_amount'  => $data['settled_amount'],
                'settlement_note' => $data['settlement_note'] ?? null,
            ]);
        });

        return redirect()->route('provident-fund.show', $providentFund->id)
            ->with('success', 'Provident Fund settled successfully.');
    }
}