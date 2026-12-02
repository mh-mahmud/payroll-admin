@extends('layouts.master')

@section('content')
<div class="page-container" style="padding: 20px;">
    <div class="page-header" style="display: flex; justify-content: space-between; margin-bottom: 20px;">
        <h2>Group Schedules</h2>
        <div style="display: flex; gap: 10px;">
            <button class="btn btn-secondary" onclick="openGroupModal()">+ Add Group</button>
            <a href="{{ route('schedule.group.list') }}" class="btn btn-outline-primary">
                <i class="bi bi-list-ul"></i> Group List
            </a>
            <a href="{{ route('schedule.group.create') }}" class="btn btn-primary">+ Add Group Schedule</a>
        </div>
    </div>

    <table class="table table-bordered" style="background: #fff;">
        <thead>
            <tr>
                <th>Group Code</th>
                <th>Group Name</th>
                <th>Employee Qty</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Shift</th>
            </tr>
        </thead>
        <tbody>
            @forelse($groups as $group)
            <tr>
                <td>{{ $group->group_code }}</td>
                <td>{{ $group->group_name }}</td>
                <td>{{ $group->employee_qty }}</td>
                <td>{{ $group->start_date ?? 'N/A' }}</td>
                <td>{{ $group->end_date ?? 'N/A' }}</td>
                <td>{{ $group->latest_shift }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center">No groups found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Add Group Modal --}}
<div class="modal fade" id="groupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="groupForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Group Code</label>
                        <input type="text" name="group_code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Group Name</label>
                        <input type="text" name="group_name" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('endScript')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = new bootstrap.Modal(document.getElementById('groupModal'));
        window.openGroupModal = () => modal.show();

        document.getElementById('groupForm').addEventListener('submit', function (e) {
            e.preventDefault();
            fetch("{{ route('schedule.group.store') }}", {
                method: 'POST',
                body: new FormData(this),
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) location.reload();
                else alert(data.message || 'Error occurred');
            });
        });
    });
</script>
@endsection