@extends('layouts.master')

@section('title', 'Manage Exit')

@section('content')
@php
    $money = fn($v) => '৳' . number_format((float) $v, 2);
    $paid  = (bool) $exit->paid_at;
    $held  = $exit->heldAssets();
@endphp
<div class="container-fluid">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Manage Exit — {{ $exit->employee?->name }}</h4>
            <p class="text-muted mb-0">
                {{ $exit->type_label }} · Last day {{ $exit->last_working_date->format('d M Y') }}
                <span class="badge bg-warning text-dark">Open</span>
                @if($exit->deactivated_at)<span class="badge bg-dark">Login disabled</span>@endif
            </p>
        </div>
        <a href="{{ route('exits.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <form method="POST" action="{{ route('exits.update', $exit) }}">
        @csrf @method('PUT')

        {{-- 1. NOTICE --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">1. Separation & Notice Period</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            @foreach(\App\Models\EmployeeExit::TYPES as $k=>$v)
                                <option value="{{ $k }}" @selected(old('type', $exit->type)==$k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Notice Date</label>
                        <input type="date" name="notice_date" value="{{ old('notice_date', $exit->notice_date->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Notice Period (days)</label>
                        <input type="number" name="notice_period_days" value="{{ old('notice_period_days', $exit->notice_period_days) }}" min="0" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Last Working Date</label>
                        <input type="date" name="last_working_date" value="{{ old('last_working_date', $exit->last_working_date->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Reason</label>
                        <input name="reason" value="{{ old('reason', $exit->reason) }}" class="form-control">
                    </div>
                </div>
                <div class="text-muted small mt-2">Notice served: {{ $exit->notice_served_days }} days (auto: notice date → last working date)</div>
            </div>
        </div>

        {{-- 2. CHECKLIST --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">2. Exit Checklist</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="assets_returned" value="1" id="c1" @checked(old('assets_returned', $exit->assets_returned))>
                            <label class="form-check-label" for="c1">Company assets returned</label>
                        </div>
                        <small class="text-muted">{{ $held->count() ? 'Holding: '.$held->implode(', ') : 'No active assets assigned' }}</small>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="dues_cleared" value="1" id="c2" @checked(old('dues_cleared', $exit->dues_cleared))>
                            <label class="form-check-label" for="c2">All dues / advances cleared</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="c3" @checked($exit->final_salary_paid) disabled>
                            <label class="form-check-label" for="c3">Final salary paid <small class="text-muted">(auto on “Mark as Paid”)</small></label>
                        </div>
                    </div>
                    <div class="col-12">
                        <input name="clearance_remarks" value="{{ old('clearance_remarks', $exit->clearance_remarks) }}" class="form-control" placeholder="Clearance remarks">
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. SETTLEMENT --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-bold">3. Final Settlement</span>
                @unless($paid)
                    <button name="action" value="calculate" class="btn btn-sm btn-outline-primary">Auto Calculate</button>
                @endunless
            </div>
            <div class="card-body">
                <p class="text-muted small">
                    Basic {{ $money($exit->basic_salary) }} · Gross {{ $money($exit->gross_salary) }} · Per day {{ $money($exit->per_day_salary) }}
                    · Pending days {{ $exit->pending_salary_days }} · Service {{ $exit->service_years }} yr
                </p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-success fw-bold mb-1">Earnings</div>
                        @foreach(['pending_salary'=>'Pending Salary','leave_encashment'=>'Leave Encashment','gratuity'=>'Gratuity','notice_pay'=>'Notice Pay (company termination)','other_additions'=>'Other Additions'] as $f=>$label)
                            <div class="input-group input-group-sm mb-1">
                                <span class="input-group-text" style="width:250px">{{ $label }}</span>
                                <input type="number" step="0.01" min="0" name="{{ $f }}" value="{{ old($f, $exit->$f) }}" class="form-control" @readonly($paid)>
                            </div>
                        @endforeach
                    </div>
                    <div class="col-md-6">
                        <div class="text-danger fw-bold mb-1">Deductions</div>
                        @foreach(['notice_recovery'=>'Notice Shortfall Recovery','loan_recovery'=>'Loan Recovery','asset_recovery'=>'Asset / Dues Recovery','other_deductions'=>'Other Deductions'] as $f=>$label)
                            <div class="input-group input-group-sm mb-1">
                                <span class="input-group-text" style="width:250px">{{ $label }}</span>
                                <input type="number" step="0.01" min="0" name="{{ $f }}" value="{{ old($f, $exit->$f) }}" class="form-control" @readonly($paid)>
                            </div>
                        @endforeach
                        <div class="mt-2 fs-5">Net Payable:
                            <b class="{{ $exit->net_payable < 0 ? 'text-danger' : 'text-success' }}">{{ $money($exit->net_payable) }}</b>
                        </div>
                    </div>
                </div>

                @unless($paid)
                    <div class="row g-2 mt-2">
                        <div class="col-md-3">
                            <select name="payment_method" class="form-select form-select-sm">
                                <option value="">Payment method</option>
                                @foreach(['Cash','Bank Transfer','Cheque','Mobile Banking'] as $pm)<option>{{ $pm }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button name="action" value="pay" class="btn btn-success btn-sm"
                                    onclick="return confirm('Mark final settlement as paid? Amounts will be locked.')">Mark as Paid</button>
                        </div>
                    </div>
                @else
                    <div class="alert alert-success py-2 mt-3 mb-0">Paid on {{ $exit->paid_at->format('d M Y') }} via {{ $exit->payment_method }}.</div>
                @endunless
            </div>
        </div>

        {{-- 4. INTERVIEW --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-bold">4. Exit Interview</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Interview Date</label>
                        <input type="date" name="interview_date" value="{{ old('interview_date', optional($exit->interview_date)->toDateString()) }}" class="form-control">
                    </div>
                    @foreach(['rating_environment'=>'Work Environment','rating_management'=>'Management','rating_salary'=>'Salary & Benefits'] as $f=>$label)
                        <div class="col-md-2">
                            <label class="form-label">{{ $label }}</label>
                            <select name="{{ $f }}" class="form-select">
                                <option value="">—</option>
                                @for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected(old($f, $exit->$f)==$i)>{{ $i }} / 5</option>@endfor
                            </select>
                        </div>
                    @endforeach
                    <div class="col-md-3">
                        <label class="form-label">Would rejoin?</label>
                        <select name="would_rejoin" class="form-select">
                            <option value="">—</option>
                            <option value="1" @selected($exit->would_rejoin === true)>Yes</option>
                            <option value="0" @selected($exit->would_rejoin === false)>No</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Feedback</label>
                        <textarea name="feedback" rows="3" class="form-control">{{ old('feedback', $exit->feedback) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <button name="action" value="save" class="btn btn-primary">Save Changes</button>
        <a href="{{ route('exits.index') }}" class="btn btn-secondary">Back</a>
    </form>

    {{-- 5. COMPLETE / CANCEL --}}
    <div class="card border-dark shadow-sm mt-4 mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <b>Complete Exit</b>
                <div class="text-muted small">Needs: assets returned + dues cleared + final salary paid. Employee becomes inactive and login is disabled.</div>
            </div>
            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('exits.cancel', $exit) }}" onsubmit="return confirm('Cancel this exit?')">
                    @csrf <button class="btn btn-outline-danger">Cancel Exit</button>
                </form>
                <form method="POST" action="{{ route('exits.complete', $exit) }}" onsubmit="return confirm('Complete exit and disable login?')">
                    @csrf <button class="btn btn-dark">Complete Exit</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection