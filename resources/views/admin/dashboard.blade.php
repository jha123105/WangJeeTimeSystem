@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
@php
    $lateDiff   = $comparison['metrics'][2]['diff'] ?? 0;
    $absentDiff = $comparison['metrics'][3]['diff'] ?? 0;
@endphp

<div class="space-y-5 min-w-0">

    <!-- =================================================================== -->
    <!-- 1. TODAY'S PULSE: 4 CORE KPI CARDS                                  -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3.5 sm:gap-4">

        <!-- Clocked In Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-gray-500 truncate">Clocked In</p>
                <span class="px-2 py-0.5 rounded-full bg-forest/10 text-forest text-[11px] font-extrabold shrink-0">
                    {{ $attendanceRate }}%
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-forest mt-2">
                {{ $totalPresentToday }}
                <span class="text-xs sm:text-sm font-semibold text-gray-400">/ {{ $totalEmployees }}</span>
            </p>
            <p class="text-xs text-gray-500 mt-1.5 truncate">
                <strong class="text-charcoal">{{ $onDutyNowCount }}</strong> on duty &bull;
                <strong class="text-charcoal">{{ $completedShiftCount }}</strong> out
            </p>
        </div>

        <!-- On Time Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-gray-500 truncate">On Time</p>
                <span class="px-2 py-0.5 rounded-full bg-problue/10 text-problue text-[11px] font-extrabold shrink-0">
                    {{ $punctualityRate }}%
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-charcoal mt-2">{{ $onTimeToday }}</p>
            <p class="text-xs text-gray-500 mt-1.5 truncate">
                @if($unscheduledToday > 0)
                    Includes <strong class="text-forest">{{ $unscheduledToday }}</strong> flexible
                @else
                    Within grace period
                @endif
            </p>
        </div>

        <!-- Late Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-gray-500 truncate">Late Today</p>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold shrink-0 {{ $lateDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-alertred/15 text-alertred' }}">
                    {{ $lateDiff > 0 ? '+' . $lateDiff : $lateDiff }} vs yest.
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $lateToday > 0 ? 'text-alertred' : 'text-charcoal' }} mt-2">
                {{ $lateToday }}
            </p>
            <p class="text-xs text-gray-500 mt-1.5 truncate">
                {{ $lateToday > 0 ? 'Arrived past grace period' : 'No late arrivals' }}
            </p>
        </div>

        <!-- Absent Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-gray-500 truncate">Absent Today</p>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold shrink-0 {{ $absentDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                    {{ $absentDiff > 0 ? '+' . $absentDiff : $absentDiff }} vs yest.
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $absentToday > 0 ? 'text-amber-700' : 'text-charcoal' }} mt-2">
                {{ $absentToday }}
            </p>
            <p class="text-xs text-gray-500 mt-1.5 truncate">
                Out of <strong class="text-charcoal">{{ $scheduledTodayCount }}</strong> scheduled
            </p>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 2. ACTIONABLE DAILY WATCHLIST: WHO NEEDS ATTENTION TODAY            -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 items-stretch">

        <!-- Late Arrivals Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 shrink-0">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm sm:text-base font-bold text-charcoal">Late Arrivals Today</h3>
                    <span class="px-2 py-0.5 rounded-full bg-alertred/15 text-alertred text-xs font-bold">
                        {{ $lateToday }}
                    </span>
                </div>
                <a href="{{ route('admin.attendance', ['range' => 'today', 'status' => 'late']) }}" class="text-xs font-semibold text-problue hover:underline">
                    View Logs &rarr;
                </a>
            </div>

            @if($lateEmployees->isEmpty())
                <div class="mt-3 py-5 text-center rounded-xl bg-softbg border border-gray-200/80 px-4">
                    <p class="text-xs sm:text-sm font-semibold text-forest">All clocked-in staff arrived on time.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-1 max-h-48 overflow-y-auto pr-1 custom-scrollbar">
                    @foreach($lateEmployees as $log)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-bold text-charcoal truncate">
                                    {{ $log->employee->full_name ?? 'Employee' }}
                                </p>
                                <p class="text-[11px] text-gray-500 font-mono mt-0.5">
                                    In: {{ $log->time_in ? $log->time_in->format('h:i A') : '—' }}
                                    @if(!empty($log->late_display))
                                        <span class="text-alertred font-sans font-semibold">({{ $log->late_display }})</span>
                                    @endif
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred text-[10px] font-bold uppercase shrink-0">
                                Late
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Absent Staff Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 shrink-0">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm sm:text-base font-bold text-charcoal">Absent Staff Today</h3>
                    <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold">
                        {{ $absentToday }}
                    </span>
                </div>
                <a href="{{ route('admin.schedules') }}" class="text-xs font-semibold text-forest hover:underline">
                    Check Roster &rarr;
                </a>
            </div>

            @if($absentEmployees->isEmpty())
                <div class="mt-3 py-5 text-center rounded-xl bg-softbg border border-gray-200/80 px-4">
                    <p class="text-xs sm:text-sm font-semibold text-charcoal">No absences right now.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-1 max-h-48 overflow-y-auto pr-1 custom-scrollbar">
                    @foreach($absentEmployees as $emp)
                        @php
                            $sched = $emp->today_schedule ?? null;
                            $shiftWindow = $sched
                                ? \Carbon\Carbon::parse($sched->start_time)->format('g:i A') . ' – ' . \Carbon\Carbon::parse($sched->end_time)->format('g:i A')
                                : 'Scheduled Today';
                        @endphp
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs sm:text-sm font-bold text-charcoal truncate">{{ $emp->full_name }}</p>
                                <p class="text-[11px] text-gray-500 font-mono mt-0.5">
                                    Shift: {{ $shiftWindow }}
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-[10px] font-bold uppercase shrink-0">
                                Absent
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 3. 7-DAY TREND & HOURS SUMMARY                                      -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">

        <!-- Left (8 cols): 7-Day Attendance Overview -->
        <div class="lg:col-span-8 bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 min-w-0 flex flex-col justify-between">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-charcoal">7-Day Attendance Trend</h3>
                    <p class="text-xs text-gray-500">Present vs. Late check-ins over the past 7 days</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.attendance') }}" class="text-xs font-semibold text-forest hover:underline">
                        Open Scanner &rarr;
                    </a>
                    <a href="{{ route('admin.reports', ['period' => 'weekly']) }}" class="text-xs font-semibold text-problue hover:underline">
                        Full Reports &rarr;
                    </a>
                </div>
            </div>
            <div class="relative h-52 sm:h-56 w-full">
                <canvas id="attendanceTrendChart"></canvas>
            </div>
        </div>

        <!-- Right (4 cols): Logged Hours & Key Takeaway -->
        <div class="lg:col-span-4 bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <h3 class="text-sm sm:text-base font-bold text-charcoal pb-2.5 border-b border-gray-100">
                    Hours & Summary
                </h3>

                <!-- Today's Hours Logged -->
                <div class="p-3.5 rounded-xl bg-softbg border border-gray-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">Logged Today</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $comparison['hours_diff'] >= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                            {{ $comparison['hours_diff'] >= 0 ? '+' : '' }}{{ number_format($comparison['hours_diff'], 1) }}h vs yest.
                        </span>
                    </div>
                    <div class="mt-1.5 flex items-baseline justify-between font-mono">
                        <span class="text-xl font-extrabold text-charcoal">{{ number_format($comparison['hours_today'], 1) }} hrs</span>
                        <span class="text-xs text-gray-400">Yest: {{ number_format($comparison['hours_yesterday'], 1) }}h</span>
                    </div>
                </div>

                <!-- Weekly Hours Total -->
                <div class="p-3.5 rounded-xl bg-softbg border border-gray-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-gray-500">This Week Total</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $weeklyHoursDiff >= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                            {{ $weeklyHoursDiff >= 0 ? '+' : '' }}{{ number_format($weeklyHoursDiff, 1) }}h vs last wk
                        </span>
                    </div>
                    <p class="mt-1.5 text-xl font-extrabold font-mono text-problue">
                        {{ number_format($weeklyHours, 1) }} hrs
                    </p>
                </div>
            </div>

            <!-- Single Key Operational Insight -->
            @if(!empty($insights[0]))
                <div class="p-3.5 rounded-xl bg-forest/5 border border-forest/15 flex items-start gap-2.5 text-xs text-charcoal">
                    <span class="w-2 h-2 rounded-full bg-forest mt-1.5 shrink-0"></span>
                    <p class="leading-relaxed">
                        <strong class="text-forest">Key Note:</strong> {{ $insights[0]['text'] }}
                    </p>
                </div>
            @endif
        </div>

    </div>

</div>

<style>
    .custom-scrollbar::-webkit-scrollbar { width: 6px; }
    .custom-scrollbar::-webkit-scrollbar-track { background: #f3f4f6; border-radius: 9999px; }
    .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const trendCtx = document.getElementById('attendanceTrendChart').getContext('2d');
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'On Time / Present',
                        data: @json($presentTrend),
                        backgroundColor: '#166534',
                        borderRadius: 6,
                    },
                    {
                        label: 'Late',
                        data: @json($lateTrend),
                        backgroundColor: '#dc2626',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 12, font: { size: 11 } }
                    }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    });
</script>
@endsection