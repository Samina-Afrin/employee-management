@extends('layouts.master')
@section('title', 'Edit Asset')
@section('content')
<div class="container-fluid">
    <h4>Edit Asset</h4>
    <a href="{{ route('company-assets.index') }}" class="btn btn-secondary mb-3">Back</a>

    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('company-assets.update', $companyAsset) }}">
        @csrf @method('PUT')
        <div class="row">
            <div class="col-md-6 mb-3"><label>Asset Code *</label><input name="asset_code" value="{{ old('asset_code', $companyAsset->asset_code) }}" class="form-control" required></div>
            <div class="col-md-6 mb-3"><label>Asset Name *</label><input name="asset_name" value="{{ old('asset_name', $companyAsset->asset_name) }}" class="form-control" required></div>
            <div class="col-md-6 mb-3"><label>Category</label><input name="category" value="{{ old('category', $companyAsset->category) }}" class="form-control"></div>
            <div class="col-md-6 mb-3"><label>Serial Number</label><input name="serial_number" value="{{ old('serial_number', $companyAsset->serial_number) }}" class="form-control"></div>
            <div class="col-md-6 mb-3">
                <label>Status *</label>
                <select name="status" class="form-select" required>
                    <option value="1" @selected(old('status', $companyAsset->status)==1)>Active</option>
                    <option value="0" @selected(old('status', $companyAsset->status)==0)>Inactive</option>
                </select>
            </div>
        </div>
        <button class="btn btn-primary">Update</button>
    </form>
</div>
@endsection