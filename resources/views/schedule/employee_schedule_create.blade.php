@extends('layouts.master')

@section('content')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<div class="page-container" style="max-width: 800px; margin: 0 auto; padding-top: 40px;">
    <div class="card">
        <div class="card-header">
            <h3>Assign Employee Schedule</h3>
        </div>
        <div class="card-body">
            <form action="{{ route('schedule.employee.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                <div class="mb-3">
                    <label class="form-label">Select Shift</label>
                    <select name="shift_id" class="form-control" required>
                        <option value="">-- Select Shift --</option>
                        @foreach($shifts as $shift)
                            <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <label class="form-label fw-bold">Choose Assignment Method</label>
                    <div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="method" id="methodManual" value="manual" checked>
                            <label class="form-check-label" for="methodManual">Manual Select</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="method" id="methodExcel" value="excel">
                            <label class="form-check-label" for="methodExcel">Upload Excel</label>
                        </div>
                    </div>
                </div>

                <div id="manualSection" class="mb-3">
                    <label class="form-label">Select Employees (Multiple)</label>
                    <select name="employee_ids[]" id="employeeSelect" class="form-control select2" multiple style="width: 100%;">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div id="excelSection" class="mb-3" style="display: none;">
                    <label class="form-label">Upload Excel (employee_code, employee_name, department_id)</label>
                    <input type="file" name="excel_file" class="form-control" accept=".xlsx, .xls, .csv">
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-success w-100">Save Assignments</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "Search and select employees...",
            allowClear: true
        });

        $('input[name="method"]').change(function() {
            if ($(this).val() === 'manual') {
                $('#manualSection').show();
                $('#excelSection').hide();
                $('#employeeSelect').prop('required', true);
                $('input[name="excel_file"]').prop('required', false);
            } else {
                $('#manualSection').hide();
                $('#excelSection').show();
                $('#employeeSelect').prop('required', false);
                $('input[name="excel_file"]').prop('required', true);
            }
        });
    });
</script>
@endsection