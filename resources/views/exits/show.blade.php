@extends('layouts.master')

@section('title', 'Exit Details')

@section('content')
@php
    $money = fn($v) => '৳' . number_format((float) $v, 2);
    $emp   = $exit->employee;
@endphp
<div class="container-fluid">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">{{ $emp?->name }} — Exit Details</h4>
            <p class="text-muted mb-0">
                {{ $exit->type_label }} ·
                <span class="badge bg-{{ ['open'=>'warning','completed'=>'success','cancelled'=>'secondary'][$exit->status] }}">{{ ucfirst($exit->status) }}</span>
                @if($exit->deactivated_at)<span class="badge bg-dark">Login disabled</span>@endif
            </p>
        </div>
        <div class="d-flex gap-1">
            <a href="{{ route('exits.index') }}" class="btn btn-secondary">Back</a>
            @if($exit->status === 'open')
                <a href="{{ route('exits.edit', $exit) }}" class="btn btn-primary">Edit</a>
            @endif
            @if($exit->status === 'completed')
                <button type="button" class="btn btn-outline-primary" onclick="printLetter('letter-experience')">Experience Letter</button>
                <button type="button" class="btn btn-outline-primary" onclick="printLetter('letter-release')">Release Letter</button>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold">Separation & Notice</div>
                <table class="table table-sm mb-0">
                    <tr><th style="width:200px">Employee</th><td>{{ $emp?->name }}</td></tr>
                    <tr><th>Type</th><td>{{ $exit->type_label }}</td></tr>
                    <tr><th>Notice Date</th><td>{{ $exit->notice_date->format('d M Y') }}</td></tr>
                    <tr><th>Notice Period</th><td>{{ $exit->notice_period_days }} days (served {{ $exit->notice_served_days }})</td></tr>
                    <tr><th>Last Working Date</th><td>{{ $exit->last_working_date->format('d M Y') }}</td></tr>
                    <tr><th>Reason</th><td>{{ $exit->reason ?: '—' }}</td></tr>
                    <tr><th>Completed At</th><td>{{ $exit->completed_at?->format('d M Y, h:i A') ?? '—' }}</td></tr>
                </table>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold">Exit Checklist</div>
                <table class="table table-sm mb-0">
                    <tr><th style="width:200px">Assets returned</th><td><span class="badge bg-{{ $exit->assets_returned ? 'success':'secondary' }}">{{ $exit->assets_returned ? 'Done':'Pending' }}</span></td></tr>
                    <tr><th>Dues cleared</th><td><span class="badge bg-{{ $exit->dues_cleared ? 'success':'secondary' }}">{{ $exit->dues_cleared ? 'Done':'Pending' }}</span></td></tr>
                    <tr><th>Final salary paid</th><td><span class="badge bg-{{ $exit->final_salary_paid ? 'success':'secondary' }}">{{ $exit->final_salary_paid ? 'Done':'Pending' }}</span></td></tr>
                    <tr><th>Remarks</th><td>{{ $exit->clearance_remarks ?: '—' }}</td></tr>
                </table>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold">Final Settlement</div>
                <table class="table table-sm mb-0">
                    <tr class="table-light"><th colspan="2" class="text-success">Earnings</th></tr>
                    <tr><td>Pending Salary</td><td class="text-end">{{ $money($exit->pending_salary) }}</td></tr>
                    <tr><td>Leave Encashment</td><td class="text-end">{{ $money($exit->leave_encashment) }}</td></tr>
                    <tr><td>Gratuity</td><td class="text-end">{{ $money($exit->gratuity) }}</td></tr>
                    <tr><td>Notice Pay</td><td class="text-end">{{ $money($exit->notice_pay) }}</td></tr>
                    <tr><td>Other Additions</td><td class="text-end">{{ $money($exit->other_additions) }}</td></tr>
                    <tr class="table-light"><th colspan="2" class="text-danger">Deductions</th></tr>
                    <tr><td>Notice Shortfall Recovery</td><td class="text-end">{{ $money($exit->notice_recovery) }}</td></tr>
                    <tr><td>Loan Recovery</td><td class="text-end">{{ $money($exit->loan_recovery) }}</td></tr>
                    <tr><td>Asset / Dues Recovery</td><td class="text-end">{{ $money($exit->asset_recovery) }}</td></tr>
                    <tr><td>Other Deductions</td><td class="text-end">{{ $money($exit->other_deductions) }}</td></tr>
                    <tr class="table-light"><th>Net Payable</th><th class="text-end">{{ $money($exit->net_payable) }}</th></tr>
                    <tr><td>Payment</td><td class="text-end">{{ $exit->paid_at ? $exit->paid_at->format('d M Y').' · '.$exit->payment_method : 'Not paid yet' }}</td></tr>
                </table>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header fw-bold">Exit Interview</div>
                <table class="table table-sm mb-0">
                    <tr><th style="width:200px">Interview Date</th><td>{{ $exit->interview_date?->format('d M Y') ?? '—' }}</td></tr>
                    <tr><th>Work Environment</th><td>{{ $exit->rating_environment ? $exit->rating_environment.' / 5' : '—' }}</td></tr>
                    <tr><th>Management</th><td>{{ $exit->rating_management ? $exit->rating_management.' / 5' : '—' }}</td></tr>
                    <tr><th>Salary & Benefits</th><td>{{ $exit->rating_salary ? $exit->rating_salary.' / 5' : '—' }}</td></tr>
                    <tr><th>Would rejoin?</th><td>{{ is_null($exit->would_rejoin) ? '—' : ($exit->would_rejoin ? 'Yes' : 'No') }}</td></tr>
                    <tr><th>Feedback</th><td>{{ $exit->feedback ?: '—' }}</td></tr>
                </table>
            </div>
        </div>
    </div>

    {{-- LETTERS (hidden; printed in a new window) --}}
    @if($exit->status === 'completed')
        @php
            $join = $emp->joining_date ?? $emp->join_date ?? $emp->date_of_joining ?? $emp->created_at;
            $join = $join ? \Carbon\Carbon::parse($join)->format('d F Y') : '—';
            $lwd  = $exit->last_working_date->format('d F Y');
            $co   = config('app.name');
        @endphp

        <div id="letter-experience" style="display:none">
            <h3 style="text-align:center;margin:0">{{ $co }}</h3>
            <p style="text-align:right">Date: {{ now()->format('d F Y') }}</p>
            <h2 style="text-align:center;text-decoration:underline;margin:40px 0">EXPERIENCE CERTIFICATE</h2>
            <p>To Whom It May Concern,</p>
            <p>This is to certify that <b>{{ $emp->name }}</b> worked with <b>{{ $co }}</b> as
               <b>{{ $emp->designation?->name ?? 'Employee' }}</b>
               @if($emp->department?->name) in the <b>{{ $emp->department->name }}</b> department @endif
               from <b>{{ $join }}</b> to <b>{{ $lwd }}</b>.</p>
            <p>During this period we found {{ $emp->name }} to be sincere, hardworking and dedicated. We wish every success in future endeavours.</p>
            <div style="margin-top:90px;display:flex;justify-content:space-between">
                <div>_____________________<br>HR Manager</div><div>_____________________<br>Authorized Signatory</div>
            </div>
        </div>

        <div id="letter-release" style="display:none">
            <h3 style="text-align:center;margin:0">{{ $co }}</h3>
            <p style="text-align:right">Date: {{ now()->format('d F Y') }}</p>
            <p>To,<br><b>{{ $emp->name }}</b><br>{{ $emp->designation?->name }}</p>
            <h2 style="text-align:center;text-decoration:underline;margin:40px 0">RELEASE LETTER</h2>
            <p>Dear {{ $emp->name }},</p>
            <p>With reference to your {{ strtolower($exit->type_label) }} dated {{ $exit->notice_date->format('d F Y') }}, you are hereby released
               from your duties with effect from the close of working hours on <b>{{ $lwd }}</b>.</p>
            <p>You have completed all exit formalities, returned company property and your final settlement has been paid.
               The company has no further dues towards you.</p>
            <p>We thank you for your contribution and wish you success in your career.</p>
            <div style="margin-top:90px;display:flex;justify-content:space-between">
                <div>_____________________<br>HR Manager</div><div>_____________________<br>Authorized Signatory</div>
            </div>
        </div>

        <script>
            function printLetter(id) {
                const w = window.open('', '_blank');
                w.document.write('<html><head><title>Letter</title><style>body{font-family:Georgia,serif;padding:60px 80px;line-height:1.8;color:#111}</style></head><body>'
                    + document.getElementById(id).innerHTML + '</body></html>');
                w.document.close();
                w.focus();
                setTimeout(() => w.print(), 300);
            }
        </script>
    @endif
</div>
@endsection