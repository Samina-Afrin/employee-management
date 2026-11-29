@extends('layouts.master')
@section('title', 'Asset Assign')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Asset Assign</h4>
        <a href="{{ route('asset-assigns.create') }}" class="btn btn-primary">+ New Assign</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search asset/person"></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="1" @selected(request('status')==1)>Assigned</option>
                <option value="0" @selected(request('status')==0)>Returned</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-secondary">Filter</button></div>
    </form>

    <table class="table table-bordered table-striped">
        <thead><tr><th>#</th><th>Asset Name</th><th>Assigned To</th><th>Assign Date</th><th>Return Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            @forelse($assigns as $as)
                <tr>
                    <td>{{ $loop->iteration + ($assigns->currentPage()-1)*$assigns->perPage() }}</td>
                    <td>{{ $as->asset_name }} <small class="text-muted">({{ $as->asset?->asset_code }})</small></td>
                    <td>{{ $as->assigned_to }}</td>
                    <td>{{ $as->assign_date?->format('d-M-Y') }}</td>
                    <td>{{ $as->return_date?->format('d-M-Y') }}</td>
                    <td>
                        <span class="badge bg-{{ $as->status ? 'primary' : 'secondary' }}">
                            {{ $as->status ? 'Assigned' : 'Returned' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('asset-assigns.edit', $as) }}" class="btn btn-sm btn-warning">Edit</a>
                        <form action="{{ route('asset-assigns.destroy', $as) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">No assigns found.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $assigns->withQueryString()->links() }}
</div>
@endsection