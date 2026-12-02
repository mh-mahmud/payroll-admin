<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        // Dashboard authentication is resolved here to support both user guards.
    }

    public function dashboard()
    {
        $dashboardUser = Auth::user() ?: Auth::guard('employee')->user();
        if (! $dashboardUser) {
            return redirect()->route('login');
        }

        $today = today();
        $dashboardYear = now()->year;
        $totalEmployees = DB::table('employees')->count();
        $activeEmployees = DB::table('employees')->whereRaw('LOWER(employment_status) = ?', ['active'])->count();
        $probationEmployees = DB::table('employees')->whereRaw('LOWER(employment_status) = ?', ['probation'])->count();
        $pendingLeaveCount = DB::table('leave_applications')->whereRaw('LOWER(status) = ?', ['pending'])->count();
        $totalLeaveCount = DB::table('leave_applications')->count();
        $onLeaveTodayCount = DB::table('leave_applications')
            ->whereRaw('LOWER(status) = ?', ['approved'])
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->distinct('employee_id')
            ->count('employee_id');

        $newHiresQuery = DB::table('employees')->whereNotNull('date_of_joining');
        $newHiresThisMonth = (clone $newHiresQuery)
            ->whereYear('date_of_joining', $today->year)
            ->whereMonth('date_of_joining', $today->month)
            ->count();
        $yearHires = (clone $newHiresQuery)->whereYear('date_of_joining', $dashboardYear)->count();

        $pendingReviews = DB::table('employee_reviews')
            ->whereIn('status', ['Scheduled', 'In Progress'])
            ->count();
        $completedReviewsThisYear = DB::table('employee_reviews')
            ->where('status', 'Completed')
            ->whereYear('review_date', $dashboardYear)
            ->count();
        $activeSalaryBase = (float) DB::table('employees')
            ->whereRaw('LOWER(employment_status) = ?', ['active'])
            ->sum('base_salary');
        $pendingResignations = DB::table('employee_resignations')
            ->whereRaw('LOWER(status) = ?', ['pending'])
            ->count();

        $todayPanel = [
            'active_employees' => $activeEmployees,
            'new_hires' => $newHiresThisMonth,
            'on_leave' => $onLeaveTodayCount,
            'pending_leave' => $pendingLeaveCount,
            'probation' => $probationEmployees,
            'active_rate' => $totalEmployees ? round(($activeEmployees / $totalEmployees) * 100, 1) : 0,
            'pending_leave_rate' => $totalLeaveCount ? round(($pendingLeaveCount / $totalLeaveCount) * 100, 1) : 0,
            'probation_rate' => $totalEmployees ? round(($probationEmployees / $totalEmployees) * 100, 1) : 0,
        ];

        $monthlyHireRows = (clone $newHiresQuery)
            ->whereYear('date_of_joining', $dashboardYear)
            ->selectRaw('MONTH(date_of_joining) as month_number, COUNT(*) as employee_count')
            ->groupByRaw('MONTH(date_of_joining)')
            ->pluck('employee_count', 'month_number');

        $monthlyHireStats = collect(range(1, 12))->map(function ($month) use ($monthlyHireRows) {
            return [
                'label' => Carbon::create(null, $month, 1)->format('M'),
                'count' => (int) ($monthlyHireRows[$month] ?? 0),
            ];
        });

        $yearSummary = [
            'hires' => $yearHires,
            'active' => $activeEmployees,
            'leave_requests' => DB::table('leave_applications')->whereYear('applied_on', $dashboardYear)->count(),
            'reviews_completed' => $completedReviewsThisYear,
        ];

        $departmentHeadcount = DB::table('employees')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->selectRaw("COALESCE(NULLIF(departments.name, ''), NULLIF(employees.department, ''), 'Unassigned') as department_name, COUNT(employees.id) as employee_count")
            ->groupBy('departments.name', 'employees.department')
            ->orderByDesc('employee_count')
            ->orderBy('department_name')
            ->limit(6)
            ->get();

        $recentLeaveRequests = DB::table('leave_applications')
            ->join('employees', 'leave_applications.employee_id', '=', 'employees.id')
            ->leftJoin('leave_types', 'leave_applications.leave_type_id', '=', 'leave_types.id')
            ->select(
                'leave_applications.id',
                'leave_applications.employee_id',
                'leave_applications.start_date',
                'leave_applications.end_date',
                'leave_applications.days_count',
                'leave_applications.status',
                'leave_applications.applied_on',
                'leave_types.name as leave_type_name',
                'employees.name as employee_name',
                'employees.first_name',
                'employees.middle_name',
                'employees.last_name'
            )
            ->orderByDesc('leave_applications.applied_on')
            ->limit(7)
            ->get();

        $recentEmployees = DB::table('employees')
            ->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
            ->select(
                'employees.id',
                'employees.employee_code',
                'employees.name',
                'employees.first_name',
                'employees.middle_name',
                'employees.last_name',
                'employees.employment_status',
                'employees.date_of_joining',
                'departments.name as department_name'
            )
            ->orderByDesc('employees.date_of_joining')
            ->orderByDesc('employees.created_at')
            ->limit(7)
            ->get();

        $metrics = [
            ['icon' => 'employees', 'label' => 'Total Employees', 'value' => $totalEmployees, 'suffix' => '', 'note' => 'All employee records', 'theme' => 'mint'],
            ['icon' => 'active', 'label' => 'Active Employees', 'value' => $activeEmployees, 'suffix' => '', 'note' => 'Currently active', 'theme' => 'blue'],
            ['icon' => 'leave', 'label' => 'Pending Leave', 'value' => $pendingLeaveCount, 'suffix' => '', 'note' => 'Awaiting approval', 'theme' => 'violet'],
            ['icon' => 'today', 'label' => 'On Leave Today', 'value' => $onLeaveTodayCount, 'suffix' => '', 'note' => 'Approved leave in progress', 'theme' => 'rose'],
            ['icon' => 'hires', 'label' => 'New Hires This Month', 'value' => $newHiresThisMonth, 'suffix' => '', 'note' => 'By joining date', 'theme' => 'blue'],
            ['icon' => 'reviews', 'label' => 'Open Reviews', 'value' => $pendingReviews, 'suffix' => '', 'note' => 'Scheduled or in progress', 'theme' => 'mint'],
            ['icon' => 'salary', 'label' => 'Active Salary Base', 'value' => $activeSalaryBase, 'suffix' => '৳', 'note' => 'Base salary total; not payroll paid', 'theme' => 'rose', 'money' => true],
            ['icon' => 'exits', 'label' => 'Pending Resignations', 'value' => $pendingResignations, 'suffix' => '', 'note' => 'Awaiting decision', 'theme' => 'violet'],
        ];

        return view('dashboard', compact(
            'metrics',
            'todayPanel',
            'dashboardYear',
            'monthlyHireStats',
            'yearSummary',
            'departmentHeadcount',
            'recentLeaveRequests',
            'recentEmployees',
            'dashboardUser'
        ));
    }

    public function profile()
    {
        return view('single_form');
    }
}
