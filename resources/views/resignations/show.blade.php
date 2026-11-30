@extends('layouts.master')

@section('title', 'Resignation Details')

@section('content')
@php
    $r = $resignation;
    $mgrState = $r->rejected_stage === 'manager' ? 'Rejected' : ($r->manager_action_at ? 'Approved' : 'Pending');
    $hrState  = $r->rejected_stage === 'hr' ? 'Rejected'
              : ($r->hr_action_at ? 'Approved'
              : ($r->status === 'pending_hr' ? 'Pending' : '—'));
    $stateBadge = ['Approved' => 'success', 'Rejected' => 'danger', 'Pending' => 'warning text-dark', '—' => 'secondary'];
@endphp
<div class="container-fluid">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Resignation — {{ $r->employee?->name }}</h4>
            <span class="badge bg-{{ $r->status_badge }}">{{ $r->status_label }}</span>
        </div>
        <div class="d-flex gap-2">
            @if($r->status === 'pending_manager')
                <a href="{{ route('resignations.edit', $r) }}" class="btn btn-outline-secondary">Edit</a>
            @endif
            <a href="{{ route('resignations.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold">Resignation Details</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Employee</dt>
                        <dd class="col-sm-7">{{ $r->employee?->name }}</dd>
                        <dt class="col-sm-5">Resignation Date</dt>
                        <dd class="col-sm-7">{{ $r->resignation_date->format('d M Y') }}</dd>
                        <dt class="col-sm-5">Notice Period</dt>
                        <dd class="col-sm-7">{{ $r->notice_period_days }} days</dd>
                        <dt class="col-sm-5">Proposed Last Working Day</dt>
                        <dd class="col-sm-7">{{ $r->proposed_last_working_date->format('d M Y') }}</dd>
                        <dt class="col-sm-5">Approved Last Working Day</dt>
                        <dd class="col-sm-7">{{ $r->last_working_date?->format('d M Y') ?? '—' }}</dd>
                        <dt class="col-sm-5">Submitted On</dt>
                        <dd class="col-sm-7">{{ $r->created_at->format('d M Y, h:i A') }}</dd>
                        <dt class="col-sm-5">Reason</dt>
                        <dd class="col-sm-7">{!! nl2br(e($r->reason)) !!}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold">Approval Flow</div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="fw-bold">1. Employee <span class="badge bg-success">Submitted</span></div>
                        <div class="text-muted small">{{ $r->created_at->format('d M Y') }}</div>
                    </div>
                    <div class="mb-3">
                        <div class="fw-bold">2. Manager <span class="badge bg-{{ $stateBadge[$mgrState] }}">{{ $mgrState }}</span></div>
                        @if($r->manager_action_at)
                            <div class="text-muted small">{{ $r->managerUser?->name }} · {{ $r->manager_action_at->format('d M Y') }}</div>
                            @if($r->manager_remarks)<div class="small">“{{ $r->manager_remarks }}”</div>@endif
                        @endif
                    </div>
                    <div>
                        <div class="fw-bold">3. HR <span class="badge bg-{{ $stateBadge[$hrState] }}">{{ $hrState }}</span></div>
                        @if($r->hr_action_at)
                            <div class="text-muted small">{{ $r->hrUser?->name }} · {{ $r->hr_action_at->format('d M Y') }}</div>
                            @if($r->hr_remarks)<div class="small">“{{ $r->hr_remarks }}”</div>@endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- MANAGER ACTION --}}
    @if($r->status === 'pending_manager' && $canManager)
        <div class="card border-warning shadow-sm mt-3">
            <div class="card-header fw-bold">Manager Decision</div>
            <div class="card-body">
                <form method="POST" action="{{ route('resignations.manager.approve', $r) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Last Working Day <span class="text-danger">*</span></label>
                            <input type="date" name="last_working_date" value="{{ old('last_working_date', $r->proposed_last_working_date->toDateString()) }}" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Remarks (required for reject)</label>
                            <input name="remarks" value="{{ old('remarks') }}" class="form-control">
                        </div>
                    </div>
                    <div class="mt-3 d-flex gap-2">
                        <button class="btn btn-success">Approve &amp; Send to HR</button>
                        <button class="btn btn-danger" formnovalidate formaction="{{ route('resignations.manager.reject', $r) }}">Reject</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- HR ACTION --}}
    @if($r->status === 'pending_hr' && $canHr)
        <div class="card border-info shadow-sm mt-3">
            <div class="card-header fw-bold">HR Decision</div>
            <div class="card-body">
                <form method="POST" action="{{ route('resignations.hr.approve', $r) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Final Last Working Day <span class="text-danger">*</span></label>
                            <input type="date" name="last_working_date" value="{{ old('last_working_date', optional($r->last_working_date)->toDateString() ?? $r->proposed_last_working_date->toDateString()) }}" class="form-control" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Remarks (required for reject)</label>
                            <input name="remarks" value="{{ old('remarks') }}" class="form-control">
                        </div>
                    </div>
                    <div class="mt-3 d-flex gap-2">
                        <button class="btn btn-success">Final Approve</button>
                        <button class="btn btn-danger" formnovalidate formaction="{{ route('resignations.hr.reject', $r) }}">Reject</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- START EXIT --}}
    @if($r->status === 'approved')
        <div class="card border-success shadow-sm mt-3">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <b>Resignation approved</b>
                    <div class="text-muted small">Last working day: {{ $r->last_working_date?->format('d M Y') }}</div>
                </div>
                @if($r->exit_id)
                    <a href="{{ route('exits.edit', $r->exit_id) }}" class="btn btn-dark">Open Exit Process</a>
                @elseif($canHr)
                    <form method="POST" action="{{ route('resignations.start-exit', $r) }}">
                        @csrf <button class="btn btn-dark">Start Exit Process</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- WITHDRAW --}}
    @if($r->isPending() && ($isOwner || $isAdmin))
        <form method="POST" action="{{ route('resignations.withdraw', $r) }}" class="mt-3"
              onsubmit="return confirm('Withdraw this resignation?')">
            @csrf <button class="btn btn-outline-danger">Withdraw Resignation</button>
        </form>
    @endif
</div>
@endsection