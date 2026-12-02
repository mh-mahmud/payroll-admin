@extends('layouts.master')

@section('content')
<div class="page-container" style="padding: 20px;">
    <div class="page-header" style="display: flex; justify-content: space-between; margin-bottom: 20px;">
        <h2>Group List</h2>
        <a href="{{ route('schedule.group.index') }}" class="btn btn-outline-secondary">Back to Group Schedules</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-hover table-bordered mb-0" style="background: #fff;">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Group Code</th>
                        <th>Group Name</th>
                        <th>Created At</th>
                        <th style="width: 150px; text-align: center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($groups as $group)
                    <tr>
                        <td>{{ $group->id }}</td>
                        <td><span class="badge bg-secondary">{{ $group->group_code }}</span></td>
                        <td>{{ $group->group_name }}</td>
                        <td>{{ $group->created_at->format('Y-m-d') }}</td>
                        <td style="text-align: center;">
                            <button class="btn btn-sm btn-primary" onclick="editGroup({{ $group->id }}, '{{ $group->group_code }}', '{{ $group->group_name }}')">
                                Edit
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteGroup({{ $group->id }})">
                                Delete
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="text-center py-4">No groups found. Please add a group first.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">
        {{ $groups->links() }}
    </div>
</div>

{{-- Edit Group Modal --}}
<div class="modal fade" id="editGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editGroupForm">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Edit Group</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit_group_id" name="id">
                    <div class="mb-3">
                        <label>Group Code</label>
                        <input type="text" id="edit_group_code" name="group_code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Group Name</label>
                        <input type="text" id="edit_group_name" name="group_name" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Update Group</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('endScript')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const editModal = new bootstrap.Modal(document.getElementById('editGroupModal'));

        // Open Edit Modal and populate fields
        window.editGroup = function(id, code, name) {
            document.getElementById('edit_group_id').value = id;
            document.getElementById('edit_group_code').value = code;
            document.getElementById('edit_group_name').value = name;
            editModal.show();
        };

        // Handle Edit Form Submit
        document.getElementById('editGroupForm').addEventListener('submit', function(e) {
            e.preventDefault();
            let id = document.getElementById('edit_group_id').value;
            let formData = new FormData(this);

            fetch(`/schedule/group/${id}`, {
                method: 'POST', // Using POST with _method=PUT for Laravel
                body: formData,
                headers: { 
                    'X-CSRF-TOKEN': '{{ csrf_token() }}', 
                    'Accept': 'application/json' 
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Error updating group');
                }
            })
            .catch(err => console.error(err));
        });

        // Handle Delete
        window.deleteGroup = function(id) {
            if (!confirm('Are you sure you want to delete this group? This may affect schedules assigned to it.')) return;

            fetch(`/schedule/group/${id}`, {
                method: 'DELETE',
                headers: { 
                    'X-CSRF-TOKEN': '{{ csrf_token() }}', 
                    'Accept': 'application/json' 
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Error deleting group');
                }
            });
        };
    });
</script>
@endsection