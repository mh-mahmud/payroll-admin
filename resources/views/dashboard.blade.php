@extends('layouts.master')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/admin-dashboard-static.css') }}">

<div class="lumia-dashboard">
    @if (session('success'))
        <script>Swal.fire({icon:'success',title:'Success',text:@json(session('success')),showConfirmButton:false,timer:2000});</script>
    @endif
    @if (session('error'))
        <script>Swal.fire({icon:'error',title:'Error',text:@json(session('error')),showConfirmButton:false,timer:2000});</script>
    @endif

    <header class="dashboard-title">
        <div>
            <span>OVERVIEW</span>
            <h1>HR &amp; Payroll Dashboard</h1>
        </div>
        <time datetime="{{ now()->toDateString() }}">{{ now()->format('d M Y') }}</time>
    </header>

    <div class="metric-grid dashboard-metric-grid">
        @foreach($metrics as $metric)
            <article class="metric-card {{ $metric['theme'] }}">
                <div class="metric-head">
                    <div class="metric-name">
                        <span class="metric-icon" aria-hidden="true">
                            @switch($metric['icon'])
                                @case('employees')
                                    <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-6a5 5 0 0 1 5 5v1"/></svg>
                                    @break
                                @case('active')
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                                    @break
                                @case('leave')
                                    <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18M8 14h3"/></svg>
                                    @break
                                @case('today')
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    @break
                                @case('hires')
                                    <svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 10-4m6-1v8m-4-4h8"/></svg>
                                    @break
                                @case('reviews')
                                    <svg viewBox="0 0 24 24"><path d="M6 3h12v18H6zM9 8h6M9 12h6M9 16h3"/></svg>
                                    @break
                                @case('salary')
                                    <svg viewBox="0 0 24 24"><path d="M3 10h18M5 10v9m5-9v9m4-9v9m5-9v9M3 21h18M12 3 3 8h18z"/></svg>
                                    @break
                                @case('exits')
                                    <svg viewBox="0 0 24 24"><path d="M10 4H4v16h6m4-4 4-4-4-4m4 4H8"/></svg>
                                    @break
                                @default
                                    <svg viewBox="0 0 24 24"><path d="M4 18V9m5 9V5m5 13v-7m5 7V3"/></svg>
                            @endswitch
                        </span>
                        <span>{{ $metric['label'] }}</span>
                    </div>
                    <span class="metric-live">LIVE</span>
                </div>

                <div class="metric-value">
                    @if(!empty($metric['money']))
                        <small class="metric-currency">{{ $metric['suffix'] }}</small>{{ number_format((float) $metric['value'], 2) }}
                    @else
                        {{ number_format((int) $metric['value']) }}<small>{{ $metric['suffix'] }}</small>
                    @endif
                </div>
                <div class="metric-foot"><b>•</b> {{ $metric['note'] }}<i></i>updated now</div>
            </article>
        @endforeach
    </div>

    <section class="dash-card geography">
        <header class="card-heading">
            <div><span class="eyebrow">WORKFORCE OVERVIEW</span><h2>HR Snapshot</h2></div>
            <a href="{{ route('employee-list') }}">View employees <b>→</b></a>
        </header>
        <div class="country-grid">
            @foreach ([
                ['Active Employees', number_format($todayPanel['active_employees']), 'Currently active', 'violet'],
                ['New Hires', number_format($todayPanel['new_hires']), 'Joined this month', 'green'],
                ['On Leave Today', number_format($todayPanel['on_leave']), 'Approved leave', 'cyan'],
                ['Pending Leave', number_format($todayPanel['pending_leave']), 'Awaiting approval', 'slate'],
            ] as $todayStat)
            <div class="country">
                <div class="country-name"><i class="{{ $todayStat[3] }}"></i>{{ $todayStat[0] }}</div>
                <strong>{{ $todayStat[1] }} <small>{{ $todayStat[2] }}</small></strong>
                <div class="country-bar"><span class="{{ $todayStat[3] }}" style="width:100%"></span></div>
            </div>
            @endforeach
        </div>
        <div class="rings">
            @foreach ([
                [$todayPanel['active_rate'], 'Active Rate', 'of employee headcount', 'red', $todayPanel['active_rate'], '%'],
                [$todayPanel['pending_leave'], 'Pending Leave', 'requests awaiting review', 'cyan', $todayPanel['pending_leave_rate'], ''],
                [$todayPanel['probation'], 'Probation', 'employees in probation', 'orange', $todayPanel['probation_rate'], ''],
            ] as $ring)
            <div class="ring-item">
                <div class="progress-ring {{ $ring[3] }}" style="--value:{{ $ring[4] }}">{{ number_format($ring[0], $ring[5] ? 1 : 0) }}{{ $ring[5] }}</div>
                <div><strong>{{ $ring[1] }}</strong><span>{{ $ring[2] }}</span></div>
            </div>
            @endforeach
        </div>
    </section>

    <div class="dashboard-grid">
        <section class="dash-card monthly">
            <header class="card-heading">
                <div><span class="eyebrow">WORKFORCE</span><h2>Monthly Hiring Stats</h2></div>
                <a href="{{ route('employee-list') }}">{{ $dashboardYear }}</a>
            </header>
            @php
                $monthlyMax = max(1, $monthlyHireStats->max('count'));
                $chartPoints = $monthlyHireStats->values()->map(function ($stat, $index) use ($monthlyMax) {
                    $x = round(($index / 11) * 700, 1);
                    $y = round(220 - (($stat['count'] / $monthlyMax) * 190), 1);
                    return $x.','.$y;
                })->implode(' ');
            @endphp
            <div class="chart">
                <div class="y-labels"><span>{{ $monthlyMax }}</span><span>{{ (int) ceil($monthlyMax / 2) }}</span><span>0</span></div>
                <svg viewBox="0 0 700 230" preserveAspectRatio="none" aria-label="Monthly employee hiring chart">
                    <defs><linearGradient id="chartFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2f6cf3" stop-opacity=".23"/><stop offset="1" stop-color="#2f6cf3" stop-opacity=".08"/></linearGradient></defs>
                    <path class="grid-line" d="M0 1H700M0 115H700M0 229H700"/>
                    <polygon class="area" points="0,230 {{ $chartPoints }} 700,230"/>
                    <polyline class="line" points="{{ $chartPoints }}"/>
                </svg>
                <div class="months">@foreach($monthlyHireStats as $month)<span title="{{ $month['count'] }} hires">{{ $month['label'] }}</span>@endforeach</div>
            </div>
            <div class="chart-summary">
                <div><span>Hires this year</span><strong>{{ number_format($yearSummary['hires']) }}</strong></div>
                <div><span>Active employees</span><strong>{{ number_format($yearSummary['active']) }}</strong></div>
                <div><span>Leave requests</span><strong>{{ number_format($yearSummary['leave_requests']) }}</strong></div>
                <div><span>Reviews completed</span><strong>{{ number_format($yearSummary['reviews_completed']) }}</strong></div>
            </div>
        </section>

        <section class="dash-card todo">
            <header class="card-heading">
                <div><span class="eyebrow">ORGANIZATION</span><h2>Department Headcount</h2></div>
                <a href="{{ route('employee-list') }}">View employees&nbsp; →</a>
            </header>
            <div class="todo-list agent-dashboard-list">
                @forelse($departmentHeadcount as $department)
                    <div class="todo-row">
                        <span class="agent-avatar">{{ strtoupper(mb_substr($department->department_name, 0, 1)) }}</span>
                        <span class="task-name"><strong>{{ $department->department_name }}</strong><small>Employee headcount</small></span>
                        <span class="tag info">{{ number_format($department->employee_count) }} staff</span>
                    </div>
                @empty
                    <div class="dashboard-empty">No department data found.</div>
                @endforelse
            </div>
        </section>

        <section class="dash-card sales">
            <header class="card-heading">
                <div><span class="eyebrow">LEAVE MANAGEMENT</span><h2>Recent Leave Requests</h2></div>
                <a href="{{ route('leave-applications') }}">View requests&nbsp; →</a>
            </header>
            <div class="sales-period">
                <div><span class="eyebrow">PENDING APPROVAL</span><strong>Leave applications</strong></div>
                <div class="sales-total">{{ number_format($todayPanel['pending_leave']) }}</div>
            </div>
            <div class="sales-table">
                <div class="sales-row sales-th"><span>EMPLOYEE</span><span>LEAVE TYPE</span><span>STATUS</span><span>DAYS</span></div>
                @forelse($recentLeaveRequests as $request)
                    @php
                        $employeeName = trim(implode(' ', array_filter([$request->first_name, $request->middle_name, $request->last_name]))) ?: ($request->employee_name ?: 'Employee #'.$request->employee_id);
                        $leaveStatus = $request->status ?: 'Pending';
                        $leaveTag = strtolower($leaveStatus) === 'approved' ? 'success' : (strtolower($leaveStatus) === 'rejected' ? 'danger' : 'warning');
                    @endphp
                    <div class="sales-row">
                        <strong>{{ $employeeName }}</strong>
                        <span>{{ $request->leave_type_name ?: 'Leave' }}</span>
                        <span><i class="tag {{ $leaveTag }}">{{ $leaveStatus }}</i></span>
                        <b>{{ number_format((int) $request->days_count) }}</b>
                    </div>
                @empty
                    <div class="dashboard-empty">No leave requests found.</div>
                @endforelse
            </div>
            <a class="sales-link" href="{{ route('leave-applications') }}">Review leave applications&nbsp; →</a>
        </section>

        <section class="dash-card weather new-orders-panel">
            <header class="card-heading">
                <div><span class="eyebrow">WORKFORCE</span><h2>Recent Employees</h2></div>
                <a href="{{ route('employee-list') }}">View all&nbsp; →</a>
            </header>
            <div class="new-order-dashboard-list">
                @forelse($recentEmployees as $employee)
                    @php
                        $employeeName = trim(implode(' ', array_filter([$employee->first_name, $employee->middle_name, $employee->last_name]))) ?: ($employee->name ?: 'Employee');
                        $employeeStatus = $employee->employment_status ?: 'Unspecified';
                        $statusTag = strtolower($employeeStatus) === 'active' ? 'success' : (strtolower($employeeStatus) === 'terminated' ? 'danger' : 'info');
                    @endphp
                    <article class="new-order-dashboard-row">
                        <div>
                            <a href="{{ route('employee-show', $employee->id) }}">
                                {{ $employeeName }}
                            </a>
                            <span>{{ $employee->employee_code ?: 'No employee ID' }}</span>
                        </div>
                        <strong><i class="tag {{ $statusTag }}">{{ $employeeStatus }}</i></strong>
                        <div class="new-order-assignment">
                            <span class="assigned-agent-label">{{ $employee->department_name ?: 'Unassigned' }}<b>{{ $employee->date_of_joining ? \Carbon\Carbon::parse($employee->date_of_joining)->format('d M Y') : 'Joining date not set' }}</b></span>
                        </div>
                    </article>
                @empty
                    <div class="dashboard-empty">No employee records found.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
