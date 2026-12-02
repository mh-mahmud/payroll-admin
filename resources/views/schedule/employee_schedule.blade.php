@extends('layouts.master')

@section('content')
<div class="page-container" style="padding: 20px;">
    <div class="page-header" style="display: flex; justify-content: space-between; margin-bottom: 20px;">
        <h2>Employee Schedules</h2>
        <a href="{{ route('schedule.employee.create') }}" class="btn btn-primary">+ Assign Employee Shift</a>
    </div>

    <table class="table table-bordered" style="background: #fff;">
        <thead>
            <tr>
                <th>Employee Name</th>
                <th>Department Name</th>
                <th>Shift Name</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($schedules as $schedule)
            <tr>
                <td>{{ $schedule->employee->name ?? 'N/A' }} ({{ $schedule->employee_code }})</td>
                <td>{{ $schedule->department->name ?? 'N/A' }}</td>
                <td>{{ $schedule->shift->name ?? 'N/A' }}</td>
                <td>{{ $schedule->start_date }}</td>
                <td>{{ $schedule->end_date }}</td>
                <td>
                    <button class="btn btn-sm btn-danger" onclick="deleteEmployeeShift({{ $schedule->employee_shift_id }})">Delete</button>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center">No schedules found.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $schedules->links() }}
</div>

<script>
    function deleteEmployeeShift(id) {
        if(!confirm('Delete this employee schedule?')) return;
        fetch(`/schedule/employee/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        }).then(() => location.reload());
    }
</script>
@endsection