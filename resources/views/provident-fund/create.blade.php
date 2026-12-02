Blade
@extends('layouts.master')

@section('title', 'New Provident Fund Account')

@section('content')
<div class="container">
    <h3 class="mb-3">New Provident Fund Account</h3>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('provident-fund.store') }}" method="POST" class="card p-4">
        @csrf

        <div class="mb-3">
            <label class="form-label">Employee</label>
            <select name="employee_id" class="form-select" required>
                <option value="">-- Select Employee --</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>
                        {{ $emp->name }} ({{ $emp->employee_code }}) — Salary: {{ number_format((float) ($emp->monthly_salary ?? 0), 2) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Starting Contribution Month (YYYY-MM)</label>
            <input type="month"
                   name="month"
                   class="form-control"
                   value="{{ old('month', now()->format('Y-m')) }}"
                   required>
            <small class="text-muted">
                অ্যাকাউন্ট তৈরি হওয়ার সাথে সাথে এই মাসের কন্ট্রিবিউশন হিসাব হয়ে Employee Total, Company Total, Interest ও Grand Total যুক্ত হবে।
            </small>
        </div>

        <div>
            <button type="submit" class="btn btn-primary">Save & Add Contribution</button>
            <a href="{{ route('provident-fund.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
</div>
@endsection