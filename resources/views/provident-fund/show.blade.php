Blade
@extends('layouts.master')

@section('title', 'Provident Fund Details')

@section('content')
<div class="container-fluid">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <h4>
                {{ $providentFund->employee->name ?? 'N/A' }}
                <span class="badge bg-{{ ($providentFund->status ?? '') === 'active' ? 'success' : 'secondary' }}">
                    {{ ucfirst($providentFund->status ?? 'inactive') }}
                </span>
            </h4>
            <p class="text-muted mb-1">Employee Code: {{ $providentFund->employee->employee_code ?? 'N/A' }}</p>
            <p class="mb-0">Monthly Salary: {{ number_format((float) ($providentFund->employee->monthly_salary ?? 0), 2) }}</p>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3">
            <div class="card text-bg-primary mb-3">
                <div class="card-body">
                    <div>Employee Total</div>
                    <h4>{{ number_format((float) ($providentFund->employee_total ?? 0), 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-info mb-3">
                <div class="card-body">
                    <div>Company Total</div>
                    <h4>{{ number_format((float) ($providentFund->company_total ?? 0), 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning mb-3">
                <div class="card-body">
                    <div>Interest</div>
                    <h4>{{ number_format((float) ($providentFund->interest_total ?? 0), 2) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-success mb-3">
                <div class="card-body">
                    <div>Grand Total</div>
                    <h4>{{ number_format((float) ($providentFund->grand_total ?? 0), 2) }}</h4>
                </div>
            </div>
        </div>
    </div>

    @if(($providentFund->status ?? '') === 'active')
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header">Add Monthly Contribution (from Payroll)</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('provident-fund.contribution') }}">
                            @csrf
                            <input type="hidden" name="employee_id" value="{{ $providentFund->employee_id }}">
                            <div class="mb-2">
                                <label class="form-label">Month (YYYY-MM)</label>
                                <input type="month"
                                       name="month"
                                       class="form-control"
                                       value="{{ old('month', now()->format('Y-m')) }}"
                                       required>
                            </div>
                            <button type="submit" class="btn btn-primary">Add Contribution</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card mb-3 border-danger">
                    <div class="card-header text-danger">Settlement (Employee Left)</div>
                    <div class="card-body">
                        <form method="POST"
                              action="{{ route('provident-fund.settle', $providentFund->id) }}"
                              onsubmit="return confirm('Are you sure you want to settle this account?')">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">Settled Amount</label>
                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       name="settled_amount"
                                       class="form-control"
                                       value="{{ old('settled_amount', $providentFund->grand_total ?? 0) }}"
                                       required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Note</label>
                                <textarea name="settlement_note" class="form-control" rows="2">{{ old('settlement_note') }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-danger">Settle Now</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-info">
            This account was settled on
            <strong>
                {{ $providentFund->settled_at ? \Illuminate\Support\Carbon::parse($providentFund->settled_at)->format('d M Y') : 'N/A' }}
            </strong>
            for <strong>{{ number_format((float) ($providentFund->settled_amount ?? 0), 2) }}</strong>.
            @if(!empty($providentFund->settlement_note))
                <br><small>Note: {{ $providentFund->settlement_note }}</small>
            @endif
        </div>
    @endif

    <div class="card">
        <div class="card-header">Transaction Ledger</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Month</th>
                        <th>Type</th>
                        <th>Basic</th>
                        <th>Employee</th>
                        <th>Company</th>
                        <th>Interest</th>
                        <th>Note</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($providentFund->transactions ?? [] as $tx)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $tx->month ?? '-' }}</td>
                            <td><span class="badge bg-secondary">{{ $tx->type ?? '-' }}</span></td>
                            <td>{{ number_format((float) ($tx->basic_salary ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($tx->employee_amount ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($tx->company_amount ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($tx->interest_amount ?? 0), 2) }}</td>
                            <td>{{ $tx->note ?? '-' }}</td>
                            <td>
                                {{ $tx->created_at ? \Illuminate\Support\Carbon::parse($tx->created_at)->format('d M Y') : '' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-3 text-muted">No transactions yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        <a href="{{ route('provident-fund.index') }}" class="btn btn-light">Back</a>
    </div>
</div>
@endsection