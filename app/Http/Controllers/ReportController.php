<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Loan;
use App\Models\Payroll;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /* =====================================================
     |  Helpers (column name auto-detect)
     ===================================================== */

    // Model er raw attribute theke prothom jeta pawa jay seta ney
    private function pick($row, array $candidates, $default = null)
    {
        $attrs = $row->getAttributes();
        foreach ($candidates as $c) {
            if (array_key_exists($c, $attrs) && $attrs[$c] !== null && $attrs[$c] !== '') {
                return $attrs[$c];
            }
        }
        return $default;
    }

    private function label($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_object($value)) {
            foreach (['name', 'department_name', 'designation_name', 'title'] as $f) {
                if (!empty($value->{$f})) {
                    return (string) $value->{$f};
                }
            }
            return null;
        }
        return (string) $value;
    }

    // department / designation: string column, relation, ba <field>_id
    private function relatedLabel($emp, string $field): ?string
    {
        try {
            $text = $this->label($emp->{$field});
            if ($text) {
                return $text;
            }
        } catch (\Throwable $e) {
        }

        $id    = $this->pick($emp, [$field . '_id']);
        $class = 'App\\Models\\' . ucfirst($field);
        if ($id && class_exists($class)) {
            return $this->label($class::find($id));
        }
        return null;
    }

    private function employeeInfo($row): array
    {
        $emp = null;

        try {
            if (method_exists($row, 'employee')) {
                $emp = $row->employee;
            }
        } catch (\Throwable $e) {
        }

        if (!$emp && class_exists(Employee::class)) {
            $id = $this->pick($row, ['employee_id']);
            if ($id) {
                $emp = Employee::find($id);
            }
        }

        if (!$emp) {
            return ['name' => '-', 'department' => '-', 'designation' => '-'];
        }

        $name = $this->pick($emp, ['name', 'full_name', 'employee_name']);
        if (!$name) {
            $name = trim(($this->pick($emp, ['first_name']) ?? '') . ' ' . ($this->pick($emp, ['last_name']) ?? ''));
        }

        return [
            'name'        => $name ?: '-',
            'department'  => $this->relatedLabel($emp, 'department') ?? '-',
            'designation' => $this->relatedLabel($emp, 'designation') ?? '-',
        ];
    }

    // Payroll row theke "2026-12" format er month key ber kore
    private function monthKey($row): ?string
    {
        $val  = $this->pick($row, ['salary_month', 'month', 'pay_month', 'payroll_month', 'month_year', 'for_month']);
        $year = $this->pick($row, ['year', 'salary_year', 'pay_year']);

        try {
            if ($val !== null && is_numeric($val) && (int) $val >= 1 && (int) $val <= 12) {
                return sprintf('%04d-%02d', (int) ($year ?: now()->year), (int) $val);
            }

            if ($val !== null) {
                $text = (string) $val;
                if ($year && !preg_match('/\d{4}/', $text)) {
                    $text .= ' ' . $year;
                }
                return Carbon::parse($text)->format('Y-m');
            }

            return $row->created_at ? $row->created_at->format('Y-m') : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /* =====================================================
     |  Data builders
     ===================================================== */

    private function payrollData(Request $request): array
    {
        $all = Payroll::orderBy('id')->get()->map(function ($p) {
            $emp       = $this->employeeInfo($p);
            $basic     = (float) $this->pick($p, ['basic', 'basic_salary', 'basic_pay'], 0);
            $allowance = (float) $this->pick($p, ['allowance', 'allowances', 'total_allowance', 'total_allowances'], 0);
            $deduction = (float) $this->pick($p, ['deduction', 'deductions', 'total_deduction', 'total_deductions'], 0);
            $net       = $this->pick($p, ['net_salary', 'net', 'net_pay', 'net_amount', 'total_salary']);
            $net       = $net !== null ? (float) $net : ($basic + $allowance - $deduction);

            return [
                'month'       => $this->monthKey($p),
                'name'        => $emp['name'],
                'department'  => $emp['department'],
                'designation' => $emp['designation'],
                'basic'       => $basic,
                'allowance'   => $allowance,
                'deduction'   => $deduction,
                'net'         => $net,
                'status'      => ucfirst((string) $this->pick($p, ['status', 'payment_status'], '-')),
            ];
        });

        $months      = $all->pluck('month')->filter()->unique()->sortDesc()->values();
        $departments = $all->pluck('department')->filter(fn ($d) => $d !== '-')->unique()->sort()->values();

        // Month na dile sobcheye notun month auto show hobe
        $month = $request->filled('month')
            ? $request->month
            : ($months->first() ?? now()->format('Y-m'));

        $rows = $all;
        if ($month !== 'all') {
            $rows = $rows->where('month', $month);
        }
        if ($request->filled('department')) {
            $rows = $rows->where('department', $request->department);
        }
        $rows = $rows->values();

        $totals = [
            'basic'     => $rows->sum('basic'),
            'allowance' => $rows->sum('allowance'),
            'deduction' => $rows->sum('deduction'),
            'net'       => $rows->sum('net'),
        ];

        return [
            'payrolls'    => $rows,
            'totals'      => $totals,
            'month'       => $month,
            'months'      => $months,
            'departments' => $departments,
        ];
    }

    private function loanData(Request $request): array
    {
        $rows = Loan::orderBy('id')->get()->map(function ($l) {
            $emp     = $this->employeeInfo($l);
            $typeRaw = strtolower((string) $this->pick($l, ['loan_type', 'type'], ''));
            $isLong  = str_contains($typeRaw, 'long');

            $date = $this->pick($l, ['loan_date', 'date', 'applied_date', 'application_date', 'created_at']);
            try {
                $dateText = $date ? Carbon::parse($date)->format('d M Y') : '-';
            } catch (\Throwable $e) {
                $dateText = (string) $date;
            }

            $amount    = (float) $this->pick($l, ['amount', 'loan_amount', 'total_amount'], 0);
            $emiAmount = $this->pick($l, ['emi_amount', 'emi', 'monthly_installment', 'installment_amount']);
            $emiCount  = $this->pick($l, ['emi_count', 'installments', 'installment_count', 'tenure', 'duration_months'], 1);

            if ($isLong) {
                $lenderMonth = $this->pick($l, ['lender', 'lender_name', 'bank_name'], '-');
                $emiPurpose  = $emiAmount !== null
                    ? '৳ ' . number_format((float) $emiAmount, 2) . ' × ' . $emiCount
                    : '-';
            } else {
                $lenderMonth = $this->pick($l, ['deduction_month', 'month', 'for_month'], '-');
                $emiPurpose  = $this->pick($l, ['purpose', 'reason', 'description'], '-');
            }

            $status = strtolower((string) $this->pick($l, ['status'], 'pending'));

            return [
                'name'         => $emp['name'],
                'type_key'     => $isLong ? 'long_term' : 'short_term',
                'type'         => $isLong ? 'Long Term' : 'Short Term',
                'amount'       => $amount,
                'date'         => $dateText,
                'lender_month' => $lenderMonth,
                'emi_purpose'  => $emiPurpose,
                'status_key'   => $status,
                'status'       => ucfirst($status),
            ];
        });

        if ($request->filled('type')) {
            $rows = $rows->where('type_key', $request->type);
        }
        if ($request->filled('status')) {
            $rows = $rows->where('status_key', $request->status);
        }
        $rows = $rows->values();

        $active     = $rows->where('status_key', '!=', 'rejected');
        $totalLong  = $active->where('type_key', 'long_term')->sum('amount');
        $totalShort = $active->where('type_key', 'short_term')->sum('amount');

        return [
            'loans'      => $rows,
            'totalLong'  => $totalLong,
            'totalShort' => $totalShort,
            'grandTotal' => $totalLong + $totalShort,
        ];
    }

    /* =====================================================
     |  Actions
     ===================================================== */

    public function index()
    {
        return redirect()->route('reports.payroll');
    }

    public function payroll(Request $request)
    {
        return view('reports.payroll', $this->payrollData($request));
    }

    public function loan(Request $request)
    {
        return view('reports.loan', $this->loanData($request));
    }

    public function exportPayroll(Request $request)
    {
        $data = $this->payrollData($request);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['#', 'Employee', 'Department', 'Designation', 'Basic', 'Allowance', 'Deduction', 'Net Salary', 'Status']);
            foreach ($data['payrolls'] as $i => $p) {
                fputcsv($out, [
                    $i + 1, $p['name'], $p['department'], $p['designation'],
                    $p['basic'], $p['allowance'], $p['deduction'], $p['net'], $p['status'],
                ]);
            }
            fclose($out);
        }, 'payroll-report-' . $data['month'] . '.csv');
    }

    public function exportLoan(Request $request)
    {
        $data = $this->loanData($request);

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['#', 'Employee', 'Type', 'Amount', 'Date', 'Lender / Month', 'EMI / Purpose', 'Status']);
            foreach ($data['loans'] as $i => $l) {
                fputcsv($out, [
                    $i + 1, $l['name'], $l['type'], $l['amount'], $l['date'],
                    $l['lender_month'], $l['emi_purpose'], $l['status'],
                ]);
            }
            fclose($out);
        }, 'loan-report.csv');
    }
}