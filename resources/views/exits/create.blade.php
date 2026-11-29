@extends('layouts.master')

@section('title', 'Start Exit')

@section('content')
<div class="container-fluid">

    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Start Exit Process</h4>
        <a href="{{ route('exits.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('exits.store') }}" class="row g-3">
                @csrf

                <div class="col-md-6">
                    <label class="form-label">Employee <span class="text-danger">*</span></label>
                    <select name="employee_id" class="form-select" required>
                        <option value="">-- Select Employee --</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(old('employee_id')==$emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Separation Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        @foreach(\App\Models\EmployeeExit::TYPES as $k=>$v)
                            <option value="{{ $k }}" @selected(old('type')==$k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Notice Date <span class="text-danger">*</span></label>
                    <input type="date" name="notice_date" value="{{ old('notice_date', now()->toDateString()) }}" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Notice Period (days) <span class="text-danger">*</span></label>
                    <input type="number" name="notice_period_days" value="{{ old('notice_period_days', 30) }}" min="0" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Last Working Date <span class="text-danger">*</span></label>
                    <input type="date" name="last_working_date" value="{{ old('last_working_date') }}" class="form-control" required>
                </div>

                <div class="col-12">
                    <label class="form-label">Reason</label>
                    <textarea name="reason" rows="3" class="form-control">{{ old('reason') }}</textarea>
                </div>

                <div class="col-12">
                    <button class="btn btn-primary">Start Exit</button>
                    <a href="{{ route('exits.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection