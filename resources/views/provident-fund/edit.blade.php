@extends('layouts.master')

@section('title', 'Edit Provident Fund')

@section('content')
<div class="container">
    <h3>Edit Provident Fund — {{ $providentFund->employee->name ?? '' }}</h3>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul>
        </div>
    @endif

    <form action="{{ route('provident-fund.update', $providentFund->id) }}" method="POST" class="card p-4">
        @csrf @method('PUT')
        <div class="mb-3">
            <label class="form-label">Settlement Note</label>
            <textarea name="settlement_note" class="form-control" rows="3">{{ old('settlement_note', $providentFund->settlement_note) }}</textarea>
        </div>
        <div>
            <button class="btn btn-primary">Update</button>
            <a href="{{ route('provident-fund.show', $providentFund->id) }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
</div>
@endsection