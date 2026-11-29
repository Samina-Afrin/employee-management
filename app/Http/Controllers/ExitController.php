<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeExit;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ExitController extends Controller
{
    // ---------- LIST ----------
    public function index(Request $request)
    {
        $query = EmployeeExit::with('employee')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('employee', fn ($q) => $q->where('name', 'like', "%{$s}%"));
        }

        $exits = $query->paginate(15)->withQueryString();

        return view('exits.index', compact('exits'));
    }

    // ---------- CREATE ----------
    public function create()
    {
        $busy      = EmployeeExit::where('status', 'open')->pluck('employee_id');
        $employees = Employee::whereNotIn('id', $busy)->orderBy('name')->get();

        return view('exits.create', compact('employees'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id'        => 'required|exists:employees,id',
            'type'               => 'required|in:' . implode(',', array_keys(EmployeeExit::TYPES)),
            'notice_date'        => 'required|date',
            'notice_period_days' => 'required|integer|min:0|max:365',
            'last_working_date'  => 'required|date|after_or_equal:notice_date',
            'reason'             => 'nullable|string',
        ]);

        if (EmployeeExit::where('employee_id', $data['employee_id'])->where('status', 'open')->exists()) {
            return back()->withInput()->with('error', 'This employee already has an open exit.');
        }

        $data['notice_served_days'] = (int) Carbon::parse($data['notice_date'])
            ->diffInDays(Carbon::parse($data['last_working_date']));
        $data['created_by'] = auth()->id();

        $exit = EmployeeExit::create($data);

        return redirect()->route('exits.edit', $exit)
            ->with('success', 'Exit started. Complete the checklist, settlement and interview.');
    }

    // ---------- SHOW ----------
    public function show(EmployeeExit $employeeExit)
    {
        $employeeExit->load('employee');

        return view('exits.show', ['exit' => $employeeExit]);
    }

    // ---------- EDIT ----------
    public function edit(EmployeeExit $employeeExit)
    {
        if ($employeeExit->status !== 'open') {
            return redirect()->route('exits.show', $employeeExit);
        }
        $employeeExit->load('employee');

        return view('exits.edit', ['exit' => $employeeExit]);
    }

    public function update(Request $request, EmployeeExit $employeeExit)
    {
        abort_if($employeeExit->status !== 'open', 403);
        $e = $employeeExit;

        $rules = [
            'type'               => 'required|in:' . implode(',', array_keys(EmployeeExit::TYPES)),
            'reason'             => 'nullable|string',
            'notice_date'        => 'required|date',
            'notice_period_days' => 'required|integer|min:0|max:365',
            'last_working_date'  => 'required|date|after_or_equal:notice_date',
            'clearance_remarks'  => 'nullable|string|max:255',
            'interview_date'     => 'nullable|date',
            'rating_environment' => 'nullable|integer|between:1,5',
            'rating_management'  => 'nullable|integer|between:1,5',
            'rating_salary'      => 'nullable|integer|between:1,5',
            'feedback'           => 'nullable|string',
            'payment_method'     => ($request->action === 'pay' ? 'required' : 'nullable') . '|string|max:30',
        ];
        foreach (EmployeeExit::MONEY as $f) {
            $rules[$f] = 'nullable|numeric|min:0';
        }
        $request->validate($rules);

        // notice & type
        $e->fill($request->only(['type', 'reason', 'notice_date', 'notice_period_days', 'last_working_date']));
        $e->notice_served_days = (int) Carbon::parse($request->notice_date)
            ->diffInDays(Carbon::parse($request->last_working_date));

        // checklist
        $assets = $request->boolean('assets_returned');
        if ($assets && !$e->assets_returned) {
            $e->releaseAssets();
        }
        $e->assets_returned   = $assets;
        $e->dues_cleared      = $request->boolean('dues_cleared');
        $e->clearance_remarks = $request->clearance_remarks;

        // exit interview
        $e->interview_date     = $request->interview_date;
        $e->rating_environment = $request->rating_environment;
        $e->rating_management  = $request->rating_management;
        $e->rating_salary      = $request->rating_salary;
        $e->feedback           = $request->feedback;
        $e->would_rejoin       = in_array($request->would_rejoin, ['0', '1'], true) ? (bool) $request->would_rejoin : null;

        // settlement (locked after paid)
        if (!$e->paid_at) {
            foreach (EmployeeExit::MONEY as $f) {
                $e->$f = (float) $request->input($f, 0);
            }
            if ($request->action === 'calculate') {
                $e->fill($e->calcSettlement());
            }
            $e->recompute();

            if ($request->action === 'pay') {
                $e->payment_method    = $request->payment_method;
                $e->paid_at           = now();
                $e->final_salary_paid = true;
            }
        }

        $e->save();

        $msg = [
            'calculate' => 'Settlement calculated. Review and adjust if needed.',
            'pay'       => 'Final settlement marked as paid.',
        ][$request->action] ?? 'Exit updated.';

        return redirect()->route('exits.edit', $e)->with('success', $msg);
    }

    // ---------- COMPLETE / CANCEL ----------
    public function complete(EmployeeExit $employeeExit)
    {
        $e = $employeeExit;
        abort_if($e->status !== 'open', 403);

        if (!($e->assets_returned && $e->dues_cleared && $e->final_salary_paid)) {
            return back()->with('error', 'Complete the checklist first: assets returned, dues cleared, final salary paid.');
        }

        $e->deactivate();   // employee inactive + login disabled
        $e->update(['status' => 'completed', 'completed_at' => now()]);

        return redirect()->route('exits.show', $e)
            ->with('success', 'Exit completed. Employee is inactive and login is disabled.');
    }

    public function cancel(EmployeeExit $employeeExit)
    {
        abort_if($employeeExit->status !== 'open', 403);

        if ($employeeExit->deactivated_at) {
            $employeeExit->reactivate();
        }
        $employeeExit->update(['status' => 'cancelled']);

        return redirect()->route('exits.index')->with('success', 'Exit cancelled.');
    }

    // ---------- DELETE ----------
    public function destroy(EmployeeExit $employeeExit)
    {
        if ($employeeExit->status === 'completed') {
            return back()->with('error', 'A completed exit cannot be deleted.');
        }
        if ($employeeExit->deactivated_at) {
            $employeeExit->reactivate();
        }
        $employeeExit->delete();

        return redirect()->route('exits.index')->with('success', 'Exit record deleted.');
    }
}