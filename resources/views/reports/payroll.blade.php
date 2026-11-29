@extends('layouts.master')

@section('title', 'Payroll Report')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Payroll Report</h4>
            <p class="text-muted mb-0">{{ \Carbon\Carbon::create($year, $month, 1)->format('F Y') }}</p>
        </div>
        <div class="no-print">
            <a href="{{ route('reports.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
            <a href="{{ route('reports.payroll.export', ['month'=>$month,'year'=>$year]) }}" class="btn btn-success">
                <i class="bi bi-download"></i> Export CSV
            </a>
            <button onclick="window.print()" class="btn btn-outline-dark"><i class="bi bi-printer"></i> Print</button>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-3 no-print">
        <div class="col-md-3">
            <select name="month" class="form-select">
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($month==$m)>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                @endfor
            </select>
        </div>
        <div class="col-md-2"><input type="number" name="year" value="{{ $year }}" class="form-control"></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="paid" @selected($status=='paid')>Paid</option>
                <option value="pending" @selected($status=='pending')>Pending</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
    </form>

    <div class="row g-2 mb-3 summary-row">
        <div class="col-md-2"><div class="card bg-light"><div class="card-body p-2 text-center"><small>Employees</small><h5 class="mb-0">{{ $summary['count'] }}</h5></div></div></div>
        <div class="col-md-2"><div class="card bg-light"><div class="card-body p-2 text-center"><small>Gross</small><h5 class="mb-0">৳{{ number_format($summary['gross_total'], 2) }}</h5></div></div></div>
        <div class="col-md-2"><div class="card bg-light"><div class="card-body p-2 text-center"><small>Allowance</small><h5 class="mb-0">৳{{ number_format($summary['allowance_total'], 2) }}</h5></div></div></div>
        <div class="col-md-2"><div class="card bg-light"><div class="card-body p-2 text-center"><small>Deduction</small><h5 class="mb-0">৳{{ number_format($summary['deduction_total'], 2) }}</h5></div></div></div>
        <div class="col-md-2"><div class="card bg-light"><div class="card-body p-2 text-center"><small>Net</small><h5 class="mb-0 text-success">৳{{ number_format($summary['net_total'], 2) }}</h5></div></div></div>
        <div class="col-md-2"><div class="card bg-light"><div class="card-body p-2 text-center"><small>Paid / Pending</small><h5 class="mb-0"><span class="text-success">{{ $summary['paid_count'] }}</span> / <span class="text-danger">{{ $summary['pending_count'] }}</span></h5></div></div></div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0 payroll-table">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>Employee</th><th>Department</th><th>Designation</th>
                            <th class="text-end">Basic</th><th class="text-end">Allowance</th>
                            <th class="text-end">Deduction</th><th class="text-end">Gross</th>
                            <th class="text-end">Net</th><th>Status</th><th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payrolls as $p)
                            <tr>
                                <td>{{ $loop->iteration + ($payrolls->currentPage()-1)*$payrolls->perPage() }}</td>
                                <td>{{ $p->employee?->name ?? '—' }}</td>
                                <td>{{ $p->employee?->department?->name ?? '—' }}</td>
                                <td>{{ $p->employee?->designation?->name ?? '—' }}</td>
                                <td class="text-end">৳{{ number_format($p->basic_salary, 2) }}</td>
                                <td class="text-end text-success">৳{{ number_format($p->total_allowance, 2) }}</td>
                                <td class="text-end text-danger">৳{{ number_format($p->total_deduction, 2) }}</td>
                                <td class="text-end fw-bold">৳{{ number_format($p->gross_salary, 2) }}</td>
                                <td class="text-end fw-bold text-primary">৳{{ number_format($p->net_salary, 2) }}</td>
                                <td><span class="badge bg-{{ $p->status=='paid'?'success':'warning' }}">{{ ucfirst($p->status) }}</span></td>
                                <td>{{ $p->payment_date?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted py-4">No payroll records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3 no-print">{{ $payrolls->withQueryString()->links() }}</div>
</div>

@push('styles')
<style>
@page { size: A4 landscape; margin: 10mm; }

@media print {
    /* hide non-report parts */
    .sidebar-wrapper, .navbar-custom, .footer-custom,
    .btn, form, .pagination, .no-print { display: none !important; }

    .main-wrapper { margin: 0 !important; padding: 0 !important; width: 100% !important; }
    body { background: #fff !important; font-size: 11px !important; }
    .container-fluid { padding: 0 !important; }

    /* keep colors (badges, text colors, header bg) */
    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

    /* summary cards: always 6 in one row */
    .summary-row { display: flex !important; flex-wrap: nowrap !important; }
    .summary-row > [class*="col-"] { flex: 0 0 16.6667% !important; max-width: 16.6667% !important; }
    .summary-row h5 { font-size: 13px !important; }

    /* card / table fix */
    .card { border: 1px solid #ccc !important; box-shadow: none !important; }
    .table-responsive { overflow: visible !important; }

    .payroll-table { width: 100% !important; border-collapse: collapse !important; font-size: 10.5px; }
    .payroll-table th,
    .payroll-table td { padding: 4px 6px !important; border: 1px solid #555 !important; vertical-align: middle; }

    /* header repeats on every page, rows never split */
    .payroll-table thead { display: table-header-group !important; }
    .payroll-table tfoot { display: table-footer-group !important; }
    .payroll-table tr { page-break-inside: avoid !important; break-inside: avoid !important; }
    .payroll-table thead th { background: #e9ecef !important; }
}
</style>
@endpush
@endsection