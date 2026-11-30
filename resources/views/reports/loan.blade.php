@extends('layouts.master')

@section('title', 'Loan Report')

@section('content')
<div class="container-fluid">

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Loan Report</h4>
            <p class="text-muted mb-0">All employee loan records</p>
        </div>
        <div>
            <a href="{{ route('reports.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
            <a href="{{ route('reports.loan.export') }}" class="btn btn-success"><i class="bi bi-download"></i> Export CSV</a>
            <button onclick="window.print()" class="btn btn-outline-dark"><i class="bi bi-printer"></i> Print</button>
        </div>
    </div>

    {{-- Filter Form --}}
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="pending" @selected($status=='pending')>Pending</option>
                <option value="approved" @selected($status=='approved')>Approved</option>
                <option value="paid" @selected($status=='paid')>Paid</option>
                <option value="rejected" @selected($status=='rejected')>Rejected</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
    </form>

    
    <div class="row g-2 mb-3" id="summaryRow">
        <div class="col-md-3 summary-col">
            <div class="card bg-light">
                <div class="card-body p-2 text-center">
                    <small>Total Loans</small>
                    <h5 class="mb-0">{{ $summary['count'] }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 summary-col">
            <div class="card bg-light">
                <div class="card-body p-2 text-center">
                    <small>Total Amount</small>
                    <h5 class="mb-0">৳{{ number_format($summary['total_amount'], 2) }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 summary-col">
            <div class="card bg-light">
                <div class="card-body p-2 text-center">
                    <small>Approved / Pending / Paid</small>
                    <h5 class="mb-0">
                        <span class="text-success">{{ $summary['approved_count'] }}</span> /
                        <span class="text-warning">{{ $summary['pending_count'] }}</span> /
                        <span class="text-primary">{{ $summary['paid_count'] }}</span>
                    </h5>
                </div>
            </div>
        </div>
        <div class="col-md-3 summary-col">
            <div class="card bg-light">
                <div class="card-body p-2 text-center">
                    <small>Outstanding</small>
                    <h5 class="mb-0">৳{{ number_format($summary['total_amount'] - $summary['paid_total'], 2) }}</h5>
                </div>
            </div>
        </div>
    </div>

    {{-- Loan Table --}}
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>Employee</th><th>Department</th><th>Designation</th>
                            <th class="text-end">Amount</th><th>Installment</th><th>Applied</th><th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loans as $l)
                            @php
                                $badge = match($l->status) {
                                    'approved'=>'success','paid'=>'primary','pending'=>'warning','rejected'=>'danger',default=>'secondary'
                                };
                            @endphp
                            <tr>
                                <td>{{ $loop->iteration + ($loans->currentPage()-1)*$loans->perPage() }}</td>
                                <td>{{ $l->employee?->name ?? '—' }}</td>
                                <td>{{ $l->employee?->department?->name ?? '—' }}</td>
                                <td>{{ $l->employee?->designation?->name ?? '—' }}</td>
                                <td class="text-end fw-bold">৳{{ number_format($l->amount, 2) }}</td>
                                <td>{{ $l->installment ?? '—' }}</td>
                                <td>{{ $l->created_at?->format('d M Y') }}</td>
                                <td><span class="badge bg-{{ $badge }}">{{ ucfirst($l->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">No loan records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $loans->withQueryString()->links() }}</div>
</div>

@push('styles')
<style>
/* ===== Print CSS ===== */
@media print {

    
    .sidebar-wrapper,
    .navbar-custom,
    .footer-custom,
    .btn,
    form,
    .pagination {
        display: none !important;
    }

    .main-wrapper { margin: 0 !important; }

    
    #summaryRow {
        display: flex !important;
        flex-wrap: nowrap !important;
        gap: 4px !important;
        width: 100% !important;
    }
    #summaryRow .summary-col {
        flex: 0 0 25% !important;
        max-width: 25% !important;
        width: 25% !important;
    }
    #summaryRow .card {
        border: 1px solid #999 !important;
        box-shadow: none !important;
        height: 100% !important;
    }
    #summaryRow .card-body {
        padding: 6px !important;
    }
    #summaryRow small {
        font-size: 10px !important;
        display: block !important;
    }
    #summaryRow h5 {
        font-size: 13px !important;
        margin-top: 2px !important;
    }

    
    thead { display: table-header-group; }
    tr { page-break-inside: avoid; }

    .card { box-shadow: none !important; }
}
</style>
@endpush
@endsection