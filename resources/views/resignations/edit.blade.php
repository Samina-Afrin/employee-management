@extends('layouts.master')

@section('title', 'Edit Resignation')

@section('content')
<div class="container-fluid">

    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Edit Resignation — {{ $resignation->employee?->name }}</h4>
        <a href="{{ route('resignations.show', $resignation) }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('resignations.update', $resignation) }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Resignation Date</label>
                        <input type="date" name="resignation_date" value="{{ old('resignation_date', $resignation->resignation_date->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Proposed Last Working Day</label>
                        <input type="date" name="proposed_last_working_date" value="{{ old('proposed_last_working_date', $resignation->proposed_last_working_date->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Notice Period (days)</label>
                        <input type="number" name="notice_period_days" value="{{ old('notice_period_days', $resignation->notice_period_days) }}" min="0" max="365" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Reason</label>
                        <textarea name="reason" rows="4" class="form-control" required>{{ old('reason', $resignation->reason) }}</textarea>
                    </div>
                </div>
                <div class="mt-3">
                    <button class="btn btn-primary">Save Changes</button>
                    <a href="{{ route('resignations.show', $resignation) }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection