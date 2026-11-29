@extends('layouts.master')
@section('title', 'Asset Details')
@section('content')
<div class="container-fluid">
    <h4>Asset: {{ $companyAsset->asset_name }}</h4>
    <a href="{{ route('company-assets.index') }}" class="btn btn-secondary mb-3">Back</a>

    <div class="card mb-3">
        <div class="card-body">
            <p><strong>Code:</strong> {{ $companyAsset->asset_code }}</p>
            <p><strong>Category:</strong> {{ $companyAsset->category }}</p>
            <p><strong>Serial:</strong> {{ $companyAsset->serial_number }}</p>
            <p><strong>Status:</strong> {{ $companyAsset->status ? 'Active' : 'Inactive' }}</p>
        </div>
    </div>

    <h5>Assign History</h5>
    <table class="table table-bordered">
        <thead><tr><th>#</th><th>Assigned To</th><th>Asset Name</th><th>Assign Date</th><th>Return Date</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($companyAsset->assigns as $i => $as)
                <tr>
                    <td>{{ $i+1 }}</td>
                    <td>{{ $as->assigned_to }}</td>
                    <td>{{ $as->asset_name }}</td>
                    <td>{{ $as->assign_date?->format('d-M-Y') }}</td>
                    <td>{{ $as->return_date?->format('d-M-Y') }}</td>
                    <td>{{ $as->status ? 'Assigned' : 'Returned' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">No assign history.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection