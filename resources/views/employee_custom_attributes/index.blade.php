@extends('layouts.master')
@section('content')
<div class="toolbar"><div class="container-fluid d-flex justify-content-between align-items-center"><div><h1 class="fs-3 fw-bolder mb-1">Custom Attributes</h1><small class="text-muted">Manage the fields shown in employee forms.</small></div><div class="d-flex gap-2"><a href="{{ route('employee-list') }}" class="btn btn-sm btn-light">Employees</a><a href="{{ route('employee-custom-attributes.create') }}" class="btn btn-sm btn-success">Add Attribute</a></div></div></div>
<div class="container-fluid py-6">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="card"><div class="table-responsive"><table class="table table-row-bordered align-middle mb-0">
        <thead><tr><th class="ps-5">Label</th><th>Type</th><th>Required</th><th>Status</th><th>Order</th><th class="text-end pe-5">Actions</th></tr></thead>
        <tbody>
        @forelse($attributes as $attribute)
            <tr><td class="ps-5">{{ $attribute->label }}</td><td>{{ ucfirst($attribute->type) }}</td><td>{{ $attribute->is_required ? 'Yes' : 'No' }}</td><td><span class="badge badge-light-{{ $attribute->is_active ? 'success' : 'secondary' }}">{{ $attribute->is_active ? 'Active' : 'Inactive' }}</span></td><td>{{ $attribute->sort_order }}</td><td class="text-end pe-5"><div class="d-inline-flex gap-2"><a class="btn btn-sm btn-light" href="{{ route('employee-custom-attributes.edit', $attribute->id) }}">Edit</a><form method="POST" action="{{ route('employee-custom-attributes.destroy', $attribute->id) }}" onsubmit="return confirm('Delete this attribute and its saved employee values?')">@csrf @method('DELETE')<button class="btn btn-sm btn-light-danger">Delete</button></form></div></td></tr>
        @empty
            <tr><td colspan="6" class="text-center py-8 text-muted">No custom attributes yet.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
</div>
@endsection
