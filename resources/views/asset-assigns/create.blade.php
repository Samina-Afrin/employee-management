@extends('layouts.master')
@section('title', 'Create Asset Assign')
@section('content')
<div class="container-fluid">
    <h4>Create Asset Assign</h4>
    <a href="{{ route('asset-assigns.index') }}" class="btn btn-secondary mb-3">Back</a>

    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('asset-assigns.store') }}">
        @csrf
        <div class="row">
            <div class="col-md-6 mb-3">
                <label>Asset *</label>
                <select name="asset_id" class="form-select" required>
                    <option value="">-- Select Asset --</option>
                    @foreach($assets as $a)
                        <option value="{{ $a->id }}" @selected(old('asset_id')==$a->id)>
                            {{ $a->asset_name }} ({{ $a->asset_code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3"><label>Assigned To</label><input name="assigned_to" value="{{ old('assigned_to') }}" class="form-control" placeholder="Employee name"></div>
            <div class="col-md-6 mb-3"><label>Assign Date</label><input type="date" name="assign_date" value="{{ old('assign_date', now()->format('Y-m-d')) }}" class="form-control"></div>
            <div class="col-md-6 mb-3"><label>Return Date</label><input type="date" name="return_date" value="{{ old('return_date') }}" class="form-control"></div>
            <div class="col-md-6 mb-3">
                <label>Status *</label>
                <select name="status" class="form-select" required>
                    <option value="1" @selected(old('status',1)==1)>Assigned</option>
                    <option value="0" @selected(old('status')==0)>Returned</option>
                </select>
            </div>
        </div>
        <button class="btn btn-primary">Save</button>
    </form>
</div>
@endsection