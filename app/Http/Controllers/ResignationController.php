<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\Resignation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ResignationController extends Controller
{
    // Role-er nam: space, underscore, dash bad diye lowercase kore milano hoy
    private const MANAGER_ROLES = ['manager', 'linemanager', 'departmenthead', 'admin', 'administrator', 'superadmin'];
    private const HR_ROLES      = ['hr', 'hrmanager', 'hradmin', 'humanresources', 'admin', 'administrator', 'superadmin'];
    private const ADMIN_ROLES   = ['admin', 'administrator', 'superadmin'];

    // ---------- helpers ----------
    private function usesRoles(): bool
    {
        $u = auth()->user();

        return $u && method_exists($u, 'getRoleNames');
    }

    private function roles(): array
    {
        if (! $this->usesRoles()) {
            return [];
        }

        return auth()->user()->getRoleNames()
            ->map(fn ($r) => preg_replace('/[\s_\-]+/', '', strtolower($r)))
            ->all();
    }

    // User model-e role system na thakle shobai approve korte pabe (test-er jonno)
    private function canManager(): bool
    {
        return ! $this->usesRoles() || (bool) array_intersect($this->roles(), self::MANAGER_ROLES);
    }

    private function canHr(): bool
    {
        return ! $this->usesRoles() || (bool) array_intersect($this->roles(), self::HR_ROLES);
    }

    private function isAdmin(): bool
    {
        return ! $this->usesRoles() || (bool) array_intersect($this->roles(), self::ADMIN_ROLES);
    }

    private function privileged(): bool
    {
        return $this->canManager() || $this->canHr();
    }

    private function myEmployee(): ?Employee
    {
        $u = auth()->user();
        if (! $u) {
            return null;
        }
        if (Schema::hasColumn('employees', 'user_id')) {
            $e = Employee::where('user_id', $u->id)->first();
            if ($e) {
                return $e;
            }
        }
        if ($u->email && Schema::hasColumn('employees', 'email')) {
            return Employee::where('email', $u->email)->first();
        }

        return null;
    }

    private function isOwner(Resignation $r): bool
    {
        $me = $this->myEmployee();

        return ($me && (int) $r->employee_id === (int) $me->id)
            || (int) $r->submitted_by === (int) auth()->id();
    }

    private function flags(?Resignation $r = null): array
    {
        return [
            'canManager' => $this->canManager(),
            'canHr'      => $this->canHr(),
            'isAdmin'    => $this->isAdmin(),
            'isOwner'    => $r ? $this->isOwner($r) : false,
        ];
    }

    private function authorizeView(Resignation $r): void
    {
        abort_unless($this->privileged() || $this->isOwner($r), 403);
    }

    // ---------- LIST ----------
    public function index(Request $request)
    {
        $query = Resignation::with('employee')->latest();

        if (! $this->privileged()) {
            $query->where('employee_id', $this->myEmployee()?->id ?? 0);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('employee', fn ($q) => $q->where('name', 'like', "%{$s}%"));
        }

        $resignations = $query->paginate(15)->withQueryString();

        return view('resignations.index', ['resignations' => $resignations] + $this->flags());
    }

    // ---------- CREATE ----------
    public function create()
    {
        $me = $this->myEmployee();

        $employees = (! $this->privileged() && $me)
            ? collect([$me])
            : Employee::orderBy('name')->get();

        return view('resignations.create', compact('employees', 'me'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'employee_id'                => 'required|exists:employees,id',
            'resignation_date'           => 'required|date',
            'proposed_last_working_date' => 'required|date|after_or_equal:resignation_date',
            'notice_period_days'         => 'required|integer|min:0|max:365',
            'reason'                     => 'required|string|max:2000',
        ]);

        if (! $this->privileged()) {
            $me = $this->myEmployee();
            if (! $me) {
                return back()->withInput()->with('error', 'Your login is not linked to an employee record.');
            }
            $data['employee_id'] = $me->id;
        }

        $active = Resignation::where('employee_id', $data['employee_id'])
            ->whereIn('status', ['pending_manager', 'pending_hr', 'approved'])
            ->exists();
        if ($active) {
            return back()->withInput()->with('error', 'This employee already has an active resignation request.');
        }

        $data['status']       = 'pending_manager';
        $data['submitted_by'] = auth()->id();

        $resignation = Resignation::create($data);

        return redirect()->route('resignations.show', $resignation)
            ->with('success', 'Resignation submitted. It is now waiting for manager approval.');
    }

    // ---------- SHOW ----------
    public function show(Resignation $resignation)
    {
        $this->authorizeView($resignation);
        $resignation->load('employee', 'managerUser', 'hrUser', 'exitRecord');

        return view('resignations.show', ['resignation' => $resignation] + $this->flags($resignation));
    }

    // ---------- EDIT ----------
    public function edit(Resignation $resignation)
    {
        $this->authorizeView($resignation);
        abort_unless($resignation->status === 'pending_manager', 403);
        $resignation->load('employee');

        return view('resignations.edit', compact('resignation'));
    }

    public function update(Request $request, Resignation $resignation)
    {
        $this->authorizeView($resignation);
        abort_unless($resignation->status === 'pending_manager', 403);

        $data = $request->validate([
            'resignation_date'           => 'required|date',
            'proposed_last_working_date' => 'required|date|after_or_equal:resignation_date',
            'notice_period_days'         => 'required|integer|min:0|max:365',
            'reason'                     => 'required|string|max:2000',
        ]);

        $resignation->update($data);

        return redirect()->route('resignations.show', $resignation)->with('success', 'Resignation updated.');
    }

    // ---------- MANAGER ----------
    public function managerApprove(Request $request, Resignation $resignation)
    {
        abort_unless($resignation->status === 'pending_manager' && $this->canManager(), 403);

        $data = $request->validate([
            'last_working_date' => 'required|date|after_or_equal:' . $resignation->resignation_date->toDateString(),
            'remarks'           => 'nullable|string|max:1000',
        ]);

        $resignation->update([
            'last_working_date' => $data['last_working_date'],
            'manager_remarks'   => $data['remarks'] ?? null,
            'manager_action_by' => auth()->id(),
            'manager_action_at' => now(),
            'status'            => 'pending_hr',
        ]);

        return redirect()->route('resignations.show', $resignation)
            ->with('success', 'Approved by manager. Now waiting for HR.');
    }

    public function managerReject(Request $request, Resignation $resignation)
    {
        abort_unless($resignation->status === 'pending_manager' && $this->canManager(), 403);

        $data = $request->validate(['remarks' => 'required|string|max:1000']);

        $resignation->update([
            'manager_remarks'   => $data['remarks'],
            'manager_action_by' => auth()->id(),
            'manager_action_at' => now(),
            'status'            => 'rejected',
            'rejected_stage'    => 'manager',
        ]);

        return redirect()->route('resignations.show', $resignation)->with('success', 'Resignation rejected by manager.');
    }

    // ---------- HR ----------
    public function hrApprove(Request $request, Resignation $resignation)
    {
        abort_unless($resignation->status === 'pending_hr' && $this->canHr(), 403);

        $data = $request->validate([
            'last_working_date' => 'required|date|after_or_equal:' . $resignation->resignation_date->toDateString(),
            'remarks'           => 'nullable|string|max:1000',
        ]);

        $resignation->update([
            'last_working_date' => $data['last_working_date'],
            'hr_remarks'        => $data['remarks'] ?? null,
            'hr_action_by'      => auth()->id(),
            'hr_action_at'      => now(),
            'status'            => 'approved',
        ]);

        return redirect()->route('resignations.show', $resignation)
            ->with('success', 'Resignation approved by HR. You can now start the exit process.');
    }

    public function hrReject(Request $request, Resignation $resignation)
    {
        abort_unless($resignation->status === 'pending_hr' && $this->canHr(), 403);

        $data = $request->validate(['remarks' => 'required|string|max:1000']);

        $resignation->update([
            'hr_remarks'     => $data['remarks'],
            'hr_action_by'   => auth()->id(),
            'hr_action_at'   => now(),
            'status'         => 'rejected',
            'rejected_stage' => 'hr',
        ]);

        return redirect()->route('resignations.show', $resignation)->with('success', 'Resignation rejected by HR.');
    }

    // ---------- WITHDRAW / DELETE ----------
    public function withdraw(Resignation $resignation)
    {
        abort_unless($resignation->isPending() && ($this->isOwner($resignation) || $this->isAdmin()), 403);

        $resignation->update(['status' => 'withdrawn']);

        return redirect()->route('resignations.show', $resignation)->with('success', 'Resignation withdrawn.');
    }

    public function destroy(Resignation $resignation)
    {
        abort_unless($this->isAdmin() && in_array($resignation->status, ['rejected', 'withdrawn'], true), 403);

        $resignation->delete();

        return redirect()->route('resignations.index')->with('success', 'Resignation record deleted.');
    }

    // ---------- START EXIT PROCESS (Exit module-er sathe link) ----------
    public function startExit(Resignation $resignation)
    {
        abort_unless($resignation->status === 'approved' && $this->canHr(), 403);

        if ($resignation->exit_id) {
            return redirect()->route('exits.edit', $resignation->exit_id);
        }

        if (EmployeeExit::where('employee_id', $resignation->employee_id)->where('status', 'open')->exists()) {
            return back()->with('error', 'This employee already has an open exit record.');
        }

        $served = (int) abs(Carbon::parse($resignation->resignation_date)
            ->diffInDays(Carbon::parse($resignation->last_working_date)));

        $exit = EmployeeExit::create([
            'employee_id'        => $resignation->employee_id,
            'type'               => 'resignation',
            'notice_date'        => $resignation->resignation_date,
            'notice_period_days' => $resignation->notice_period_days,
            'notice_served_days' => $served,
            'last_working_date'  => $resignation->last_working_date,
            'reason'             => $resignation->reason,
            'status'             => 'open',
            'created_by'         => auth()->id(),
        ]);

        $resignation->update(['exit_id' => $exit->id]);

        return redirect()->route('exits.edit', $exit)
            ->with('success', 'Exit process started from the approved resignation.');
    }
}