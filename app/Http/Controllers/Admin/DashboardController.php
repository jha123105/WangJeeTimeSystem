<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Schedule;
use App\Services\AttendanceRuleEngine;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Keep auto-absent rows synced whenever the Dashboard is opened
        AttendanceRuleEngine::syncTodayAutoAbsents();

        $now           = Carbon::now();
        $today         = $now->toDateString();
        $todayName     = $now->format('l');
        $yesterdayObj  = $now->copy()->subDay();
        $yesterday     = $yesterdayObj->toDateString();
        $yesterdayName = $yesterdayObj->format('l');

        $weekStart     = $now->copy()->startOfWeek()->toDateString();
        $weekEnd       = $now->copy()->endOfWeek()->toDateString();
        $lastWeekStart = $now->copy()->subWeek()->startOfWeek()->toDateString();
        $lastWeekEnd   = $now->copy()->subWeek()->endOfWeek()->toDateString();

        $totalEmployees     = Employee::count();
        $gracePeriodMinutes = AttendanceRuleEngine::getSettingInt(
            ['default_grace_period', 'grace_period_minutes', 'grace_period'],
            15
        );

        // =====================================================================
        // TODAY'S ATTENDANCE METRICS
        // =====================================================================
        $todayLogs = Attendance::whereDate('date', $today)->get();

        // Include 'undertime' so the KPI card matches the 7-Day Trend Chart for on-time arrivals
        $onTimeToday       = $todayLogs->whereIn('status', ['present', 'unscheduled', 'undertime'])->count();
        $unscheduledToday  = $todayLogs->where('status', 'unscheduled')->count();
        $undertimeToday    = $todayLogs->where('status', 'undertime')->count();
        $totalPresentToday = $todayLogs
            ->filter(fn ($log) => !is_null($log->time_in) && in_array(strtolower((string) $log->status), ['present', 'unscheduled', 'late', 'undertime'], true))
            ->count();

        // Currently on floor (clocked in, not yet timed out) vs completed shift
        $onDutyNowCount      = $todayLogs->whereNotNull('time_in')->whereNull('time_out')->count();
        $completedShiftCount = $todayLogs->whereNotNull('time_in')->whereNotNull('time_out')->count();
        $hoursToday          = round((float) $todayLogs->sum('total_hours'), 2);

        // 1. LATE TODAY (Clocked in past their scheduled grace period)
        $lateEmployees = Attendance::with(['employee.schedules' => function ($q) use ($todayName) {
                $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($todayName)]);
            }])
            ->whereDate('date', $today)
            ->where('status', 'late')
            ->orderBy('time_in')
            ->get()
            ->map(function ($log) use ($today) {
                $schedule = $log->employee?->schedules?->first();
                $log->late_display = null;

                if ($schedule && !empty($schedule->start_time) && $log->time_in) {
                    $shiftStart = Carbon::parse($today . ' ' . Carbon::parse($schedule->start_time)->format('H:i:s'));
                    $timeIn     = Carbon::parse($log->time_in);

                    if ($timeIn->gt($shiftStart)) {
                        $totalMins = (int) round($shiftStart->diffInMinutes($timeIn));

                        if ($totalMins >= 60) {
                            $hrs  = intdiv($totalMins, 60);
                            $mins = $totalMins % 60;
                            $log->late_display = $mins > 0 ? "{$hrs}h {$mins}m late" : "{$hrs}h late";
                        } else {
                            $log->late_display = "{$totalMins}m late";
                        }
                    }
                }

                return $log;
            });

        // 2. ABSENT TODAY (Scheduled today, shift start has passed, and NO actual Time In recorded)
        // Exclude auto-absent placeholders (time_in is null or status === 'absent') so ended shifts remain counted all day
        $clockedInTodayIds = $todayLogs
            ->filter(fn ($log) => !is_null($log->time_in) && strtolower((string) $log->status) !== 'absent')
            ->pluck('employee_id')
            ->unique()
            ->toArray();

        $explicitAbsentTodayIds = $todayLogs
            ->filter(fn ($log) => strtolower((string) $log->status) === 'absent')
            ->pluck('employee_id')
            ->unique()
            ->toArray();

        $scheduledTodayEmployees = Employee::with(['schedules' => function ($q) use ($todayName) {
                $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($todayName)]);
            }])
            ->whereHas('schedules', function ($q) use ($todayName) {
                $q->whereRaw('LOWER(day_of_week) = ?', [strtolower($todayName)]);
            })
            ->orderBy('full_name')
            ->get();

        $scheduledTodayCount = $scheduledTodayEmployees->count();

        $absentEmployees = $scheduledTodayEmployees
            ->whereNotIn('id', $clockedInTodayIds)
            ->filter(function ($employee) use ($today, $now, $explicitAbsentTodayIds) {
                $schedule = $employee->schedules->first();
                $employee->today_schedule = $schedule;

                if (in_array($employee->id, $explicitAbsentTodayIds, true)) {
                    return true;
                }

                if (!$schedule || empty($schedule->start_time)) {
                    return false;
                }

                $shiftStart = Carbon::parse($today . ' ' . Carbon::parse($schedule->start_time)->format('H:i:s'));

                return $now->gte($shiftStart);
            })
            ->values();

        $lateToday   = $lateEmployees->count();
        $absentToday = $absentEmployees->count();

        // Keep legacy variable name for compatibility
        $presentToday = $onTimeToday;

        // =====================================================================
        // YESTERDAY'S ATTENDANCE METRICS (FOR COMPARISON)
        // =====================================================================
        $yesterdayLogs = Attendance::whereDate('date', $yesterday)->get();

        $onTimeYesterday       = $yesterdayLogs->whereIn('status', ['present', 'unscheduled', 'undertime'])->count();
        $lateYesterday         = $yesterdayLogs->where('status', 'late')->count();
        $totalPresentYesterday = $yesterdayLogs
            ->filter(fn ($log) => !is_null($log->time_in) && in_array(strtolower((string) $log->status), ['present', 'unscheduled', 'late', 'undertime'], true))
            ->count();
        $hoursYesterday        = round((float) $yesterdayLogs->sum('total_hours'), 2);

        $loggedYesterdayIds = $yesterdayLogs
            ->filter(fn ($log) => !is_null($log->time_in) && strtolower((string) $log->status) !== 'absent')
            ->pluck('employee_id')
            ->unique()
            ->toArray();

        $scheduledYesterdayCount = Schedule::whereRaw('LOWER(day_of_week) = ?', [strtolower($yesterdayName)])
            ->whereHas('employee')
            ->count();

        $unloggedScheduledYesterday = Schedule::whereRaw('LOWER(day_of_week) = ?', [strtolower($yesterdayName)])
            ->whereHas('employee')
            ->whereNotIn('employee_id', $loggedYesterdayIds)
            ->count();

        $explicitAbsentYesterday = $yesterdayLogs->where('status', 'absent')->count();
        $absentYesterday = max($explicitAbsentYesterday, $unloggedScheduledYesterday);

        // Today vs. Yesterday Comparison Payload
        $comparison = [
            'today_label'     => $now->format('D, M d'),
            'yesterday_label' => $yesterdayObj->format('D, M d'),
            'metrics' => [
                [
                    'label'     => 'Total Clocked In',
                    'today'     => $totalPresentToday,
                    'yesterday' => $totalPresentYesterday,
                    'diff'      => $totalPresentToday - $totalPresentYesterday,
                    'positive'  => 'up',
                    'unit'      => 'staff',
                ],
                [
                    'label'     => 'On-Time Arrivals',
                    'today'     => $onTimeToday,
                    'yesterday' => $onTimeYesterday,
                    'diff'      => $onTimeToday - $onTimeYesterday,
                    'positive'  => 'up',
                    'unit'      => 'staff',
                ],
                [
                    'label'     => 'Late Arrivals',
                    'today'     => $lateToday,
                    'yesterday' => $lateYesterday,
                    'diff'      => $lateToday - $lateYesterday,
                    'positive'  => 'down',
                    'unit'      => 'staff',
                ],
                [
                    'label'     => 'Absences',
                    'today'     => $absentToday,
                    'yesterday' => $absentYesterday,
                    'diff'      => $absentToday - $absentYesterday,
                    'positive'  => 'down',
                    'unit'      => 'staff',
                ],
            ],
            'hours_today'     => $hoursToday,
            'hours_yesterday' => $hoursYesterday,
            'hours_diff'      => round($hoursToday - $hoursYesterday, 2),
        ];

        // =====================================================================
        // WEEKLY HOURS & INSIGHTFUL RATES
        // =====================================================================
        $weeklyHours     = round((float) Attendance::whereBetween('date', [$weekStart, $weekEnd])->sum('total_hours'), 2);
        $lastWeekHours   = round((float) Attendance::whereBetween('date', [$lastWeekStart, $lastWeekEnd])->sum('total_hours'), 2);
        $weeklyHoursDiff = round($weeklyHours - $lastWeekHours, 2);

        $punctualityRate = $totalPresentToday > 0
            ? (int) round(($onTimeToday / $totalPresentToday) * 100)
            : 100;

        $attendanceRate = $scheduledTodayCount > 0
            ? min(100, (int) round(($totalPresentToday / $scheduledTodayCount) * 100))
            : ($totalPresentToday > 0 ? 100 : 0);

        $absentRate = $scheduledTodayCount > 0
            ? min(100, (int) round(($absentToday / $scheduledTodayCount) * 100))
            : 0;

        // Dynamic Operational Insights
        $insights = [];

        if ($totalPresentToday > 0) {
            $insights[] = [
                'type' => $punctualityRate >= 90 ? 'positive' : 'warning',
                'text' => "{$punctualityRate}% punctuality rate today ({$onTimeToday} on-time out of {$totalPresentToday} clocked-in staff).",
            ];
        } elseif ($scheduledTodayCount === 0) {
            $insights[] = [
                'type' => 'neutral',
                'text' => "No fixed shifts are scheduled for {$todayName}; any staff who scan in are logged penalty-free.",
            ];
        } else {
            $insights[] = [
                'type' => 'neutral',
                'text' => "{$scheduledTodayCount} staff scheduled for {$todayName}; awaiting first Time-In scans.",
            ];
        }

        $presentDelta = $totalPresentToday - $totalPresentYesterday;
        if ($presentDelta > 0) {
            $insights[] = [
                'type' => 'positive',
                'text' => "Turnout is up by {$presentDelta} staff vs. yesterday ({$totalPresentToday} vs. {$totalPresentYesterday} clocked in).",
            ];
        } elseif ($presentDelta < 0) {
            $absDelta = abs($presentDelta);
            $insights[] = [
                'type' => 'warning',
                'text' => "Turnout is down by {$absDelta} staff vs. yesterday ({$totalPresentToday} vs. {$totalPresentYesterday} clocked in).",
            ];
        } elseif ($onDutyNowCount > 0) {
            $insights[] = [
                'type' => 'info',
                'text' => "{$onDutyNowCount} staff currently on duty on the floor; {$completedShiftCount} have completed their shift.",
            ];
        } elseif ($unscheduledToday > 0) {
            $insights[] = [
                'type' => 'info',
                'text' => "{$unscheduledToday} employee(s) reported under unscheduled duty today (penalty-free).",
            ];
        } else {
            $insights[] = [
                'type' => 'neutral',
                'text' => "Total attendance matches yesterday's headcount ({$totalPresentToday} staff clocked in).",
            ];
        }

        // =====================================================================
        // LAST 7 DAYS TREND CHART
        // =====================================================================
        $chartLabels  = [];
        $presentTrend = [];
        $lateTrend    = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $chartLabels[]  = $day->format('M d');
            $presentTrend[] = Attendance::whereDate('date', $day->toDateString())
                ->whereIn('status', ['present', 'unscheduled', 'undertime'])
                ->count();
            $lateTrend[]    = Attendance::whereDate('date', $day->toDateString())
                ->where('status', 'late')
                ->count();
        }

        return view('admin.dashboard', compact(
            'totalEmployees',
            'gracePeriodMinutes',
            'presentToday',
            'onTimeToday',
            'unscheduledToday',
            'undertimeToday',
            'totalPresentToday',
            'onDutyNowCount',
            'completedShiftCount',
            'scheduledTodayCount',
            'lateToday',
            'absentToday',
            'absentRate',
            'weeklyHours',
            'lastWeekHours',
            'weeklyHoursDiff',
            'punctualityRate',
            'attendanceRate',
            'comparison',
            'insights',
            'lateEmployees',
            'absentEmployees',
            'chartLabels',
            'presentTrend',
            'lateTrend'
        ));
    }
}