@extends('layouts.master')

@section('content')
<div class="page-container" style="padding: 20px;">
    <div class="page-header" style="display: flex; justify-content: space-between; margin-bottom: 20px;">
        <h2>Department Schedules</h2>
        <button class="btn btn-primary" onclick="openModal()">+ Add Department Schedule</button>
    </div>

    <table class="table table-bordered" style="background: #fff;">
        <thead>
            <tr>
                <th>Department Name</th>
                <th>Shift Name</th>
                <th>Total Employee</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($schedules as $schedule)
            <tr>
                <td>{{ $schedule->department->name ?? 'N/A' }}</td>
                <td>{{ $schedule->shift->name ?? 'N/A' }}</td>
                <td>{{ $schedule->total_employees }}</td>
                <td>{{ $schedule->start_date }}</td>
                <td>{{ $schedule->end_date }}</td>
                <td>
                    <button class="btn btn-sm btn-danger" onclick="deleteSchedule({{ $schedule->id }})">Delete</button>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center">No schedules found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Modal --}}
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="scheduleForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Department Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Select Department</label>
                        <select name="department_id" class="form-control" required>
                            <option value="">-- Select --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Select Shift</label>
                        <select name="shift_id" class="form-control" required>
                            <option value="">-- Select --</option>
                            @foreach($shifts as $shift)
                                <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Start Date</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>End Date</label>
                        <input type="date" name="end_date" class="form-control" required>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const modal = new bootstrap.Modal(document.getElementById('scheduleModal'));
    function openModal() { modal.show(); }

    document.getElementById('scheduleForm').addEventListener('submit', function(e) {
        e.preventDefault();
        fetch("{{ route('schedule.department.store') }}", {
            method: 'POST',
            body: new FormData(this),
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                location.reload();
            } else {
                alert(data.message || 'Error occurred');
            }
        });
    });

    function deleteSchedule(id) {
        if(!confirm('Delete this schedule? This will remove the shift for all employees in this department.')) return;
        fetch(`/schedule/department/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        }).then(() => location.reload());
    }
</script>
@endsection
