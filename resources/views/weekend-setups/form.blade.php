@extends('layouts.master')
@section('content')
@php
    $selectedDays = old('days', $setup->days ?? []);
@endphp
<div class="toolbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <div>
            <h1 class="fs-3 fw-bolder mb-1">{{ $setup ? 'Edit' : 'Create' }} Weekend Setup</h1>
            <div class="text-muted">Choose one or more days to make up the weekend.</div>
        </div>
        <a href="{{ route('weekend-setups.index') }}" class="btn btn-sm btn-light">← Back</a>
    </div>
</div>
<div class="container-fluid py-6">
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ $setup ? route('weekend-setups.update', $setup->id) : route('weekend-setups.store') }}">
        @csrf
        @if ($setup) @method('PUT') @endif
        <div class="card">
            <div class="card-body">
                <div class="row g-5">
                    <div class="col-md-6">
                        <label class="form-label required" for="weekend-title">Weekend Title</label>
                        <input id="weekend-title" name="title" value="{{ old('title', $setup->title ?? '') }}" class="form-control" minlength="2" maxlength="100" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="weekend-status">Status</label>
                        <select id="weekend-status" name="status" class="form-select" required>
                            <option value="1" @selected((string) old('status', $setup->status ?? 1) === '1')>Active</option>
                            <option value="0" @selected((string) old('status', $setup->status ?? 1) === '0')>Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label required d-block">Select Days</label>
                        <div class="d-flex flex-wrap gap-5">
                            @foreach ($days as $day)
                                <label class="form-check">
                                    <input type="checkbox" name="days[]" value="{{ $day }}" class="form-check-input" @checked(in_array($day, $selectedDays, true))>
                                    <span class="form-check-label">{{ $day }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('days')
                            <div class="text-danger mt-2">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-3">
                <a href="{{ route('weekend-setups.index') }}" class="btn btn-light">Cancel</a>
                <button class="btn btn-success">Save Weekend Setup</button>
            </div>
        </div>
    </form>
</div>
@endsection
