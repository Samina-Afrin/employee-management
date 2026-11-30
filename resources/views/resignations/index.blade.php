@extends('layouts.master')

@section('title', 'Resignations')

@section('content')
<div class="container-fluid">

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Resignations</h4>
        <a href="{{ route('resignations.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Resignation</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search employee name">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All status</option>
                @foreach(\App\Models\Resignation::STATUSES as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-secondary w-100">Filter</button>
        </div>
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Employee</th>
                        <th>Resignation Date</th>
                        <th>Proposed Last Day</th>
                        <th>Approved Last Day</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($resignations as $r)
                    <tr>
                        <td>{{ $r->id }}</td>
                        <td>{{ $r->employee?->name }}</td>
                        <td>{{ $r->resignation_date->format('d M Y') }}</td>
                        <td>{{ $r->proposed_last_working_date->format('d M Y') }}</td>
                        <td>{{ $r->last_working_date?->format('d M Y') ?? '—' }}</td>
                        <td><span class="badge bg-{{ $r->status_badge }}">{{ $r->status_label }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('resignations.show', $r) }}" class="btn btn-sm btn-outline-primary">View</a>
                            @if($r->status === 'pending_manager')
                                <a href="{{ route('resignations.edit', $r) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                            @if($isAdmin && in_array($r->status, ['rejected', 'withdrawn']))
                                <form action="{{ route('resignations.destroy', $r) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Delete this record?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No resignation found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $resignations->links() }}</div>
    </div>
</div>
@endsection