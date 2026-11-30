@extends('layouts.master')

@section('title', 'New Resignation')

@section('content')
<div class="container-fluid">

    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Submit Resignation</h4>
        <a href="{{ route('resignations.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('resignations.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Employee <span class="text-danger">*</span></label>
                        <select name="employee_id" class="form-select" required>
                            @if($employees->count() > 1)<option value="">Select employee</option>@endif
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" @selected(old('employee_id', $me?->id) == $emp->id)>{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Notice Period (days) <span class="text-danger">*</span></label>
                        <input type="number" name="notice_period_days" value="{{ old('notice_period_days', 30) }}" min="0" max="365" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Resignation Date <span class="text-danger">*</span></label>
                        <input type="date" name="resignation_date" value="{{ old('resignation_date', now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Proposed Last Working Day <span class="text-danger">*</span></label>
                        <input type="date" name="proposed_last_working_date" value="{{ old('proposed_last_working_date', now()->addDays(30)->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Reason <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="4" class="form-control" required>{{ old('reason') }}</textarea>
                    </div>
                </div>
                <div class="mt-3">
                    <button class="btn btn-primary">Submit Resignation</button>
                    <a href="{{ route('resignations.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection