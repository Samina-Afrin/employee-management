@extends('layouts.master')

@section('title', 'Employee Exit')

@section('content')
<div class="container-fluid">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">Employee Exit</h4>
            <p class="text-muted mb-0">Resignation, termination, clearance & final settlement</p>
        </div>
        <a href="{{ route('exits.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Start Exit</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search employee name">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                @foreach(['open'=>'Open','completed'=>'Completed','cancelled'=>'Cancelled'] as $k=>$v)
                    <option value="{{ $k }}" @selected(request('status')==$k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-secondary w-100">Filter</button></div>
    </form>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-bordered mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>Employee</th><th>Type</th><th>Notice Date</th><th>Last Day</th>
                            <th>Checklist</th><th class="text-end">Net Payable</th><th>Status</th><th style="width:210px">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($exits as $x)
                            <tr>
                                <td>{{ $loop->iteration + ($exits->currentPage()-1)*$exits->perPage() }}</td>
                                <td>{{ $x->employee?->name ?? '—' }}</td>
                                <td>{{ $x->type_label }}</td>
                                <td>{{ $x->notice_date->format('d M Y') }}</td>
                                <td>{{ $x->last_working_date->format('d M Y') }}</td>
                                <td>
                                    <span class="badge bg-{{ $x->assets_returned ? 'success':'secondary' }}">Assets</span>
                                    <span class="badge bg-{{ $x->dues_cleared ? 'success':'secondary' }}">Dues</span>
                                    <span class="badge bg-{{ $x->final_salary_paid ? 'success':'secondary' }}">Salary</span>
                                </td>
                                <td class="text-end">৳{{ number_format($x->net_payable, 2) }}</td>
                                <td>
                                    <span class="badge bg-{{ ['open'=>'warning','completed'=>'success','cancelled'=>'secondary'][$x->status] }}">{{ ucfirst($x->status) }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('exits.show', $x) }}" class="btn btn-sm btn-outline-secondary">View</a>
                                    @if($x->status === 'open')
                                        <a href="{{ route('exits.edit', $x) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endif
                                    @if($x->status !== 'completed')
                                        <form method="POST" action="{{ route('exits.destroy', $x) }}" class="d-inline" onsubmit="return confirm('Delete this exit record?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-4">No exit records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $exits->links() }}</div>
</div>
@endsection