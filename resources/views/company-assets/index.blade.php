@extends('layouts.master')

@section('title', 'Company Assets')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Company Assets</h4>
        <a href="{{ route('company-assets.create') }}" class="btn btn-primary">+ New Asset</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search by code/name/serial"></div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="1" @selected(request('status')==1)>Active</option>
                <option value="0" @selected(request('status')==0)>Inactive</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-secondary">Filter</button></div>
    </form>

    <table class="table table-bordered table-striped">
        <thead>
            <tr>
                <th>#</th><th>Code</th><th>Name</th><th>Category</th>
                <th>Serial</th><th>Status</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($assets as $a)
                <tr>
                    <td>{{ $loop->iteration + ($assets->currentPage()-1)*$assets->perPage() }}</td>
                    <td>{{ $a->asset_code }}</td>
                    <td>{{ $a->asset_name }}</td>
                    <td>{{ $a->category }}</td>
                    <td>{{ $a->serial_number }}</td>
                    <td>
                        <span class="badge bg-{{ $a->status ? 'success' : 'secondary' }}">
                            {{ $a->status ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('company-assets.show', $a) }}" class="btn btn-sm btn-info">View</a>
                        <a href="{{ route('company-assets.edit', $a) }}" class="btn btn-sm btn-warning">Edit</a>
                        <form action="{{ route('company-assets.destroy', $a) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center">No assets found.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $assets->withQueryString()->links() }}
</div>
@endsection