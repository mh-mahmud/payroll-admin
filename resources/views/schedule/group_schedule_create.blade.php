@extends('layouts.master')

@section('content')

<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

<style>
    /* Full Page Form Layout */
    .form-page-wrapper { background: #f8fafc; min-height: calc(100vh - 60px); padding: 30px 40px; }
    .form-card { background: #fff; border-radius: 10px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; max-width: 1000px; margin: 0 auto; }
    .form-header { padding: 20px 30px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
    .form-header h2 { margin: 0; font-size: 20px; color: #1e293b; font-weight: 600; }
    .form-body { padding: 30px; }
    .form-footer { padding: 20px 30px; background: #f8fafc; border-top: 1px solid #e2e8f0; text-align: right; border-radius: 0 0 10px 10px; }
    
    /* Form Controls */
    .form-label { font-weight: 600; color: #475569; margin-bottom: 8px; font-size: 14px; }
    .form-control, .form-select { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 15px; font-size: 14px; }
    .form-control:focus, .form-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
    
    /* Select2 Overrides */
    .select2-container--bootstrap-5 .select2-selection { min-height: 45px; padding: 5px; border-color: #cbd5e1; }
    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice { background-color: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; padding: 4px 10px; font-size: 13px; }
    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove { color: #1d4ed8; margin-right: 5px; }
    
    /* Toggle Buttons (Radio disguised as tabs) */
    .method-toggle { display: flex; gap: 15px; margin-bottom: 20px; }
    .method-toggle input[type="radio"] { display: none; }
    .method-toggle label { display: inline-flex; align-items: center; padding: 10px 20px; border: 2px solid #e2e8f0; border-radius: 8px; cursor: pointer; font-weight: 500; color: #64748b; transition: all 0.2s; }
    .method-toggle input[type="radio"]:checked + label { border-color: #10b981; background: #ecfdf5; color: #047857; }
    
    /* Custom File Upload Area */
    .file-upload-box { border: 2px dashed #cbd5e1; border-radius: 8px; padding: 30px; text-align: center; background: #f8fafc; cursor: pointer; transition: 0.2s; }
    .file-upload-box:hover { border-color: #10b981; background: #f0fdf4; }
    .file-upload-box input[type="file"] { display: none; }
</style>

<div class="form-page-wrapper">
    <div class="form-card">
        <div class="form-header">
            <h2><i class="bi bi-calendar-plus"></i> Assign Group Schedule</h2>
            <a href="{{ route('schedule.group.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
        </div>

        <form action="{{ route('schedule.group.schedule.store') }}" method="POST" enctype="multipart/form-data" id="scheduleForm">
            @csrf
            <div class="form-body">
                
                <!-- Top Section: Group, Shift, Dates -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Select Group <span class="text-danger">*</span></label>
                        <select name="group_id" class="form-select" required>
                            <option value="">-- Select Group --</option>
                            @foreach($groups as $group)
                                <option value="{{ $group->id }}">{{ $group->group_code }} - {{ $group->group_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Select Shift <span class="text-danger">*</span></label>
                        <select name="shift_id" class="form-select" required>
                            <option value="">-- Select Shift --</option>
                            @foreach($shifts as $shift)
                                <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                </div>

                <hr class="mb-4">

                <!-- Assignment Method Toggle -->
                <div class="mb-2">
                    <label class="form-label d-block mb-3">Assignment Method <span class="text-danger">*</span></label>
                    <div class="method-toggle">
                        <input type="radio" name="method" id="methodManual" value="manual" checked>
                        <label for="methodManual">Manual Select</label>

                        <input type="radio" name="method" id="methodExcel" value="excel">
                        <label for="methodExcel">Upload Excel</label>
                    </div>
                </div>

                <!-- Manual Selection (Select2) -->
                <div id="manualSection" class="mb-4">
                    <label class="form-label">Select Employees</label>
                    <select name="employee_ids[]" id="employeeSelect" class="form-select select2-multiple" multiple style="width: 100%;">
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->employee_code }} - {{ $emp->name }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted mt-1 d-block">You can search and select multiple employees.</small>
                </div>

                <!-- Excel Upload Section -->
                <div id="excelSection" class="mb-4" style="display: none;">
                    <label class="form-label">Upload Excel File</label>
                    <label class="file-upload-box w-100" for="excelFileInput">
                        <i class="bi bi-cloud-arrow-up" style="font-size: 30px; color: #10b981;"></i>
                        <div class="mt-2 text-dark font-weight-bold" id="fileNameDisplay">Click here to browse or drag and drop</div>
                        <div class="text-muted small mt-1">Supported formats: .xlsx, .xls, .csv (Must contain: employee_code, employee_name, department_id)</div>
                        <input type="file" name="excel_file" id="excelFileInput" accept=".xlsx,.xls,.csv">
                    </label>
                </div>

            </div>

            <div class="form-footer">
                <a href="{{ route('schedule.group.index') }}" class="btn btn-light border me-2">Cancel</a>
                <button type="submit" class="btn btn-success px-4" style="background-color: #10b981; border: none;">
                    Save Assignments
                </button>
            </div>
        </form>
    </div>
</div>

@endsection

@section('endScript')
<!-- jQuery & Select2 JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        // Initialize Select2
        $('.select2-multiple').select2({
            theme: 'bootstrap-5',
            placeholder: "Search and select employees...",
            allowClear: true,
            width: '100%'
        });

        // Toggle Logic between Manual and Excel
        $('input[name="method"]').change(function() {
            if ($(this).val() === 'manual') {
                $('#manualSection').show();
                $('#excelSection').hide();
                $('#employeeSelect').prop('required', true);
                $('#excelFileInput').prop('required', false);
            } else {
                $('#manualSection').hide();
                $('#excelSection').show();
                $('#employeeSelect').prop('required', false);
                $('#excelFileInput').prop('required', true);
            }
        });

        // Initialize toggle state on page load
        $('input[name="method"]:checked').trigger('change');

        // Display selected file name
        $('#excelFileInput').change(function() {
            let fileName = $(this).val().split('\\').pop();
            if(fileName) {
                $('#fileNameDisplay').text(fileName).css('color', '#047857').css('font-weight', 'bold');
            } else {
                $('#fileNameDisplay').text('Click here to browse or drag and drop').css('color', '#1e293b').css('font-weight', 'normal');
            }
        });
    });
</script>
@endsection