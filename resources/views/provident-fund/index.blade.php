Blade
@extends('layouts.master')

@section('title', 'Provident Fund Accounts')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Provident Fund Accounts</h3>
        <a href="{{ route('provident-fund.create') }}" class="btn btn-primary">
            + Create Account
        </a>
    </div>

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

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('provident-fund.index') }}" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Search by employee name or code..."
                           value="{{ $search ?? request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="active" {{ ($status ?? request('status')) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="settled" {{ ($status ?? request('status')) === 'settled' ? 'selected' : '' }}>Settled</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-secondary">Filter</button>
                    <a href="{{ route('provident-fund.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th>Employee Code</th>
                        <th>Monthly Salary</th>
                        <th>Employee Total</th>
                        <th>Company Total</th>
                        <th>Interest</th>
                        <th>Grand Total</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($providentFunds as $item)
                        <tr>
                            <td>{{ ($providentFunds->firstItem() ?? 1) + $loop->index }}</td>
                            <td>{{ $item->employee->name ?? 'N/A' }}</td>
                            <td>{{ $item->employee->employee_code ?? '-' }}</td>
                            <td>{{ number_format((float) ($item->employee->monthly_salary ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($item->employee_total ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($item->company_total ?? 0), 2) }}</td>
                            <td>{{ number_format((float) ($item->interest_total ?? 0), 2) }}</td>
                            <td><strong>{{ number_format((float) ($item->grand_total ?? 0), 2) }}</strong></td>
                            <td>
                                <span class="badge bg-{{ ($item->status ?? '') === 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($item->status ?? 'inactive') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('provident-fund.show', $item->id) }}" class="btn btn-sm btn-primary">
                                    Details
                                </a>
                                @if(($item->status ?? '') !== 'settled')
                                    <form action="{{ route('provident-fund.destroy', $item->id) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this account?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            Delete
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                No provident fund accounts found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($providentFunds->hasPages())
        <div class="mt-3">
            {{ $providentFunds->links() }}
        </div>
    @endif
</div>
@endsection