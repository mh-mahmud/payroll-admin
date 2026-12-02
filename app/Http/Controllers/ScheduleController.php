<?php

namespace App\Http\Controllers;

use App\Models\EmployeeShift;
use App\Models\Department;
use App\Models\Shift;
use App\Models\Group;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    /**
     * ==========================================
     * DEPARTMENT SCHEDULE PANEL
     * ==========================================
     */
    public function departmentIndex()
    {
        $schedules = EmployeeShift::select(
                'department_id',
                'shift_id',
                'start_date',
                'end_date',
                DB::raw('COUNT(DISTINCT employee_id) as total_employees'),
                DB::raw('MIN(employee_shift_id) as id'),
                DB::raw('MAX(created_at) as latest_created') // <-- add this
            )
            ->with(['department', 'shift'])
            ->whereNotNull('department_id')
            ->groupBy('department_id', 'shift_id', 'start_date', 'end_date')
            ->orderBy('latest_created', 'desc') // <-- use the aggregate
            ->get();

        $departments = Department::all();
        $shifts = Shift::all();

        return view('schedule.department_schedule', compact('schedules', 'departments', 'shifts'));
    }

    public function departmentStore(Request $request)
    {
        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'shift_id'      => 'required|exists:shifts,id',
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
        ]);

        // Fetch all employees in the selected department
        $employees = Employee::where('department_id', $request->department_id)->get();

        if ($employees->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No employees found in this department.'], 422);
        }

        // Assign the shift to all employees in the department
        foreach ($employees as $emp) {
            EmployeeShift::create([
                'employee_id'   => $emp->id,
                'employee_code' => $emp->employee_code,
                'department_id' => $request->department_id,
                'shift_id'      => $request->shift_id,
                'start_date'    => $request->start_date,
                'end_date'      => $request->end_date,
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Department Schedule created successfully!']);
    }

    public function departmentDestroy($id)
    {
        // Find the specific record to get the grouping keys
        $record = EmployeeShift::findOrFail($id);
        
        // Delete the entire group (all employees assigned to this department/shift/date)
        EmployeeShift::where('department_id', $record->department_id)
            ->where('shift_id', $record->shift_id)
            ->where('start_date', $record->start_date)
            ->where('end_date', $record->end_date)
            ->delete();

        return response()->json(['success' => true, 'message' => 'Department Schedule deleted successfully!']);
    }

    /**
     * ==========================================
     * EMPLOYEE SCHEDULE PANEL
     * ==========================================
     */
    public function employeeIndex()
    {
        $schedules = EmployeeShift::with(['employee', 'department', 'shift'])
            ->whereNotNull('employee_id')
            ->latest()
            ->paginate(10);

        return view('schedule.employee_schedule', compact('schedules'));
    }

    public function employeeCreate()
    {
        $shifts = Shift::all();
        $employees = Employee::all();
        return view('schedule.employee_schedule_create', compact('shifts', 'employees'));
    }

    public function employeeStore(Request $request)
    {
        $request->validate([
            'shift_id'     => 'required|exists:shifts,id',
            'start_date'   => 'required|date',
            'end_date'     => 'required|date|after_or_equal:start_date',
            'employee_ids' => 'required_without:excel_file|array',
            'excel_file'   => 'required_without:employee_ids|file|mimes:xlsx,xls,csv'
        ]);

        // Handle Manual Selection
        if ($request->has('employee_ids') && is_array($request->employee_ids)) {
            $employees = Employee::whereIn('id', $request->employee_ids)->get();
            
            foreach ($employees as $emp) {
                EmployeeShift::create([
                    'employee_id'   => $emp->id,
                    'employee_code' => $emp->employee_code,
                    'department_id' => $emp->department_id,
                    'shift_id'      => $request->shift_id,
                    'start_date'    => $request->start_date,
                    'end_date'      => $request->end_date,
                ]);
            }
        }

        // Handle Excel Upload
        if ($request->hasFile('excel_file')) {
            // Note: You will need Laravel Excel installed for this to work
            // Excel::import(new EmployeeShiftImport($request->shift_id, $request->start_date, $request->end_date), $request->file('excel_file'));
        }

        return redirect()->route('schedule.employee.index')->with('success', 'Employee Schedules assigned successfully.');
    }
    
    public function employeeDestroy($id)
    {
        EmployeeShift::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Employee shift deleted successfully!']);
    }

    /**
     * ==========================================
     * GROUP SCHEDULE PANEL
     * ==========================================
     */
    /*public function groupIndex()
    {
        // Aggregate groups with count of employees, and pull shift info
        $groups = Group::withCount(['employeeShifts as employee_qty'])
            ->latest()
            ->get();

        // For each group, attach the latest shift assignment (for the Shift column)
        foreach ($groups as $group) {
            $latest = EmployeeShift::where('group_id', $group->id)
                ->with('shift')
                ->latest()
                ->first();
            $group->latest_shift = $latest->shift->name ?? 'N/A';
            $group->start_date   = $latest->start_date ?? null;
            $group->end_date     = $latest->end_date ?? null;
        }

        return view('schedule.group_schedule', compact('groups'));
    }*/

    public function groupIndex()
    {
        // Only fetch groups that have at least one record in employee_shifts
        $groups = Group::whereHas('employeeShifts') // <-- This is the key change
            ->withCount(['employeeShifts as employee_qty'])
            ->latest()
            ->get();

        // Attach the latest shift and date info
        foreach ($groups as $group) {
            $latest = EmployeeShift::where('group_id', $group->id)
                ->with('shift')
                ->latest()
                ->first();
                
            $group->latest_shift = $latest->shift->name ?? 'N/A';
            $group->start_date   = $latest->start_date ?? null;
            $group->end_date     = $latest->end_date ?? null;
        }

        return view('schedule.group_schedule', compact('groups'));
    }

    public function groupStore(Request $request)
    {
        $request->validate([
            'group_code' => 'required|string|max:100|unique:groups,group_code',
            'group_name' => 'required|string|max:255',
        ]);

        Group::create($request->only('group_code', 'group_name'));

        return response()->json(['success' => true, 'message' => 'Group created successfully!']);
    }

    public function groupScheduleCreate()
    {
        $groups    = Group::all();
        $shifts    = Shift::all();
        $employees = Employee::all();

        return view('schedule.group_schedule_create', compact('groups', 'shifts', 'employees'));
    }

    public function groupScheduleStore(Request $request)
    {
        $request->validate([
            'group_id'     => 'required|exists:groups,id',
            'shift_id'     => 'required|exists:shifts,id',
            'start_date'   => 'required|date',
            'end_date'     => 'required|date|after_or_equal:start_date',
            'employee_ids' => 'required_without:excel_file|array',
            'excel_file'   => 'required_without:employee_ids|file|mimes:xlsx,xls,csv',
        ]);

        $group = Group::findOrFail($request->group_id);

        // Manual Selection
        if ($request->has('employee_ids') && is_array($request->employee_ids)) {
            $employees = Employee::whereIn('id', $request->employee_ids)->get();

            foreach ($employees as $emp) {
                EmployeeShift::create([
                    'employee_id'   => $emp->id,
                    'employee_code' => $emp->employee_code,
                    'department_id' => $emp->department_id,
                    'shift_id'      => $request->shift_id,
                    'group_id'      => $group->id,
                    'start_date'    => $request->start_date,
                    'end_date'      => $request->end_date,
                ]);
            }
        }

        // Excel Upload
        if ($request->hasFile('excel_file')) {
            // Excel::import(new EmployeeShiftImport(
            //     $request->shift_id, $request->start_date, $request->end_date, $group->id
            // ), $request->file('excel_file'));
        }

        return redirect()->route('schedule.group.index')->with('success', 'Group schedule assigned successfully.');
    }

    /**
     * Show the Group List panel.
     */
    public function groupList()
    {
        $groups = Group::latest()->paginate(10);
        return view('schedule.group_list', compact('groups'));
    }

    /**
     * Update an existing group.
     */
    public function groupUpdate(Request $request, $id)
    {
        $request->validate([
            'group_code' => 'required|string|max:100|unique:groups,group_code,' . $id,
            'group_name' => 'required|string|max:255',
        ]);

        $group = Group::findOrFail($id);
        $group->update($request->only('group_code', 'group_name'));

        return response()->json(['success' => true, 'message' => 'Group updated successfully!']);
    }

    /**
     * Delete a group.
     */
    public function groupDestroy($id)
    {
        $group = Group::findOrFail($id);
        
        // Optional: Check if group is assigned to schedules before deleting
        // if ($group->employeeShifts()->exists()) {
        //     return response()->json(['success' => false, 'message' => 'Cannot delete: Group is assigned to schedules.'], 400);
        // }

        $group->delete();

        return response()->json(['success' => true, 'message' => 'Group deleted successfully!']);
    }


}