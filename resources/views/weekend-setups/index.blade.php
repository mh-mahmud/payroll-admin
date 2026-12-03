@extends('layouts.master')
@section('content')
<div class="toolbar">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <div>
            <h1 class="fs-3 fw-bolder mb-1">Weekend Setup</h1>
            <div class="text-muted">Manage weekend schedules and assign them to employees.</div>
        </div>
        <a href="{{ route('weekend-setups.create') }}" class="btn btn-sm btn-success">＋ Add Weekend Setup</a>
    </div>
</div>
<div class="container-fluid py-6">
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    <div class="card mb-5">
        <div class="card-body">
            <form method="GET" class="d-flex gap-3">
                <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search weekend setups">
                <button class="btn btn-light">Search</button>
                <a href="{{ route('weekend-setups.index') }}" class="btn btn-light-danger">Clear</a>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-body p-0 table-responsive">
            <table class="table table-row-bordered align-middle mb-0">
                <thead>
                    <tr><th>Weekend Title</th><th>Selected Days</th><th>Employees</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($setups as $setup)
                        <tr>
                            <td class="fw-bold">{{ $setup->title }}</td>
                            <td>{{ implode(', ', $setup->days) }}</td>
                            <td>{{ $setup->employees_count }}</td>
                            <td><span class="badge badge-light-{{ $setup->status ? 'success' : 'danger' }}">{{ $setup->status ? 'Active' : 'Inactive' }}</span></td>
                            <td class="text-end">
                                <a href="{{ route('weekend-setups.edit', $setup->id) }}" class="btn btn-sm btn-light">Edit</a>
                                <form method="POST" action="{{ route('weekend-setups.destroy', $setup->id) }}" class="d-inline" onsubmit="return confirm('Delete this weekend setup?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-light-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-10">No weekend setups found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $setups->links() }}</div>
    </div>
</div>
@endsection
