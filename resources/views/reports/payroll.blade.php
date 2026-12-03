@extends('layouts.master')
@section('title', 'Payroll Report')

@section('content')
<style>
    @page {
        size: A4 landscape;
        margin: 0;          /* browser এর date/title/url header-footer বন্ধ করে */
    }

    @media print {
        /* পুরো পেজ লুকাও, শুধু #print-area দেখাও */
        body * { visibility: hidden !important; }
        #print-area, #print-area * { visibility: visible !important; }

        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            box-sizing: border-box;
            padding: 12mm;
        }

        body { background: #fff !important; }
        .card { box-shadow: none !important; border: none !important; }
        .table-responsive { overflow: visible !important; }
        #print-area table { width: 100% !important; font-size: 11px; }
        #print-area th, #print-area td { padding: 4px 6px !important; }
        .no-print { display: none !important; }
    }
</style>

@php
    $monthLabel = $month === 'all' ? 'All Months' : \Carbon\Carbon::parse($month . '-01')->format('F Y');
@endphp

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h3 class="mb-0">Payroll Report</h3>
    <div>
        <a href="{{ route('reports.payroll.export', request()->query()) }}" class="btn btn-success">Download CSV</a>
        <button onclick="window.print()" class="btn btn-dark">Print Report</button>
    </div>
</div>

<form method="GET" action="{{ route('reports.payroll') }}" class="row g-2 mb-4 no-print">
    <div class="col-md-4">
        <label class="form-label small text-muted mb-0">Salary Month</label>
        <select name="month" class="form-select" onchange="this.form.submit()">
            <option value="all" @selected($month === 'all')>All Months</option>
            @foreach($months as $m)
                <option value="{{ $m }}" @selected($month === $m)>
                    {{ \Carbon\Carbon::parse($m . '-01')->format('F Y') }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label small text-muted mb-0">Department</label>
        <select name="department" class="form-select" onchange="this.form.submit()">
            <option value="">All Departments</option>
            @foreach($departments as $d)
                <option value="{{ $d }}" @selected(request('department') === $d)>{{ $d }}</option>
            @endforeach
        </select>
    </div>
</form>

{{-- এই div এর ভেতরের অংশটুকুই শুধু প্রিন্ট হবে --}}
<div id="print-area">

    {{-- Print header --}}
    <div class="text-center mb-3">
        <h4 class="mb-0">Delta Brac Housing Finance</h4>
        <h5 class="mb-0">Payroll Report - {{ $monthLabel }}</h5>
        @if(request('department'))
            <div>Department: {{ request('department') }}</div>
        @endif
        <small class="text-muted">Printed on: {{ now('Asia/Dhaka')->format('d M Y, h:i A') }}</small>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th><th>Employee</th><th>Department</th><th>Designation</th>
                        <th class="text-end">Basic</th><th class="text-end">Allowance</th>
                        <th class="text-end">Deduction</th><th class="text-end">Net Salary</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($payrolls as $p)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $p['name'] }}</td>
                        <td>{{ $p['department'] }}</td>
                        <td>{{ $p['designation'] }}</td>
                        <td class="text-end">{{ number_format($p['basic'], 2) }}</td>
                        <td class="text-end">{{ number_format($p['allowance'], 2) }}</td>
                        <td class="text-end">{{ number_format($p['deduction'], 2) }}</td>
                        <td class="text-end fw-bold">{{ number_format($p['net'], 2) }}</td>
                        <td>{{ $p['status'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-3">No payroll found.</td></tr>
                @endforelse
                </tbody>
                @if($payrolls->count())
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">Total</td>
                        <td class="text-end">{{ number_format($totals['basic'], 2) }}</td>
                        <td class="text-end">{{ number_format($totals['allowance'], 2) }}</td>
                        <td class="text-end">{{ number_format($totals['deduction'], 2) }}</td>
                        <td class="text-end">{{ number_format($totals['net'], 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="row text-center mt-5 pt-4">
        <div class="col-4"><hr class="mx-4">Prepared By</div>
        <div class="col-4"><hr class="mx-4">HR Manager</div>
        <div class="col-4"><hr class="mx-4">Authorized Signature</div>
    </div>

</div>
@endsection