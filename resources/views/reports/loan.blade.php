@extends('layouts.master')
@section('title', 'Loan Report')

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

        body { background: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .card { box-shadow: none !important; }
        .table-responsive { overflow: visible !important; }
        .no-print { display: none !important; }

        /* Summary card gulo pashapashi thakbe */
        .summary-row { display: flex !important; flex-wrap: nowrap !important; }
        .summary-row > div { flex: 0 0 33.3333% !important; max-width: 33.3333% !important; }
        .summary-row .card { border: 1px solid #999 !important; }

        #print-area table { width: 100% !important; font-size: 12px; }
        #print-area th, #print-area td { padding: 4px 6px !important; }
        tr { page-break-inside: avoid; }
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h3 class="mb-0">Loan Report</h3>
    <div>
        <a href="{{ route('reports.loan.export', request()->query()) }}" class="btn btn-success">Download CSV</a>
        <button onclick="window.print()" class="btn btn-dark">Print Report</button>
    </div>
</div>

<form method="GET" action="{{ route('reports.loan') }}" class="row g-2 mb-4 no-print">
    <div class="col-md-4">
        <label class="form-label small text-muted mb-0">Loan Type</label>
        <select name="type" class="form-select" onchange="this.form.submit()">
            <option value="">All Types</option>
            <option value="short_term" @selected(request('type') === 'short_term')>Short Term</option>
            <option value="long_term" @selected(request('type') === 'long_term')>Long Term</option>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label small text-muted mb-0">Status</label>
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
            <option value="approved" @selected(request('status') === 'approved')>Approved</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
        </select>
    </div>
</form>

{{-- এই div এর ভেতরের অংশটুকুই শুধু প্রিন্ট হবে --}}
<div id="print-area">

    {{-- Print header --}}
    <div class="text-center mb-3">
        <h4 class="mb-0">Delta Brac Housing Finance</h4>
        <h5 class="mb-0">Loan Report</h5>
        <small class="text-muted">Printed on: {{ now('Asia/Dhaka')->format('d M Y, h:i A') }}</small>
    </div>

    {{-- Summary: screen o print duitotei pashapashi (col-4) --}}
    <div class="row g-3 mb-3 summary-row">
        <div class="col-4"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted">Total Long Term Loan</div>
            <h5 class="mb-0">৳ {{ number_format($totalLong, 2) }}</h5>
        </div></div></div>
        <div class="col-4"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted">Total Short Term Loan</div>
            <h5 class="mb-0">৳ {{ number_format($totalShort, 2) }}</h5>
        </div></div></div>
        <div class="col-4"><div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted">Grand Total</div>
            <h5 class="mb-0">৳ {{ number_format($grandTotal, 2) }}</h5>
        </div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th><th>Employee</th><th>Type</th><th class="text-end">Amount</th><th>Date</th>
                        <th>Lender / Month</th><th>EMI / Purpose</th><th>Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($loans as $l)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $l['name'] }}</td>
                        <td>{{ $l['type'] }}</td>
                        <td class="text-end">৳ {{ number_format($l['amount'], 2) }}</td>
                        <td>{{ $l['date'] }}</td>
                        <td>{{ $l['lender_month'] }}</td>
                        <td>{{ $l['emi_purpose'] }}</td>
                        <td>{{ $l['status'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-3">No loans found.</td></tr>
                @endforelse
                </tbody>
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