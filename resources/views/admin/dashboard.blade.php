@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
@php
    $lateDiff   = $comparison['metrics'][2]['diff'] ?? 0;
    $absentDiff = $comparison['metrics'][3]['diff'] ?? 0;
@endphp

<div class="space-y-4 sm:space-y-5 min-w-0">

    <!-- =================================================================== -->
    <!-- 1. TOP: 4 CORE KPI CARDS                                            -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">

        <!-- Scheduled Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Scheduled</p>
                <span class="hidden sm:inline-flex px-2.5 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-extrabold shrink-0">
                    {{ $attendanceRate }}% turnout
                </span>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <p class="text-2xl sm:text-3xl font-extrabold text-forest leading-none">
                    {{ $scheduledTodayCount }}
                    <span class="text-sm font-semibold text-gray-400">/ {{ $totalEmployees }}</span>
                </p>
                <span class="sm:hidden px-2 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-extrabold shrink-0">
                    {{ $attendanceRate }}%
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-2.5 truncate">
                <strong class="text-charcoal">{{ $totalPresentToday }}</strong> clocked in &bull;
                <strong class="text-charcoal">{{ $onDutyNowCount }}</strong> on duty
            </p>
        </div>

        <!-- On Time Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">On Time</p>
                <span class="hidden sm:inline-flex px-2.5 py-0.5 rounded-full bg-problue/10 text-problue text-xs font-extrabold shrink-0">
                    {{ $punctualityRate }}%
                </span>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <p class="text-2xl sm:text-3xl font-extrabold text-charcoal leading-none">{{ $onTimeToday }}</p>
                <span class="sm:hidden px-2 py-0.5 rounded-full bg-problue/10 text-problue text-xs font-extrabold shrink-0">
                    {{ $punctualityRate }}%
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-2.5 truncate">
                Within grace period ({{ $gracePeriodMinutes }} mins)
            </p>
        </div>

        <!-- Late Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Late Today</p>
                <span class="hidden sm:inline-flex px-2.5 py-0.5 rounded-full text-xs font-extrabold shrink-0 {{ $lateDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-alertred/15 text-alertred' }}">
                    {{ $lateDiff > 0 ? '+' . $lateDiff : $lateDiff }} vs yest.
                </span>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <p class="text-2xl sm:text-3xl font-extrabold leading-none {{ $lateToday > 0 ? 'text-alertred' : 'text-charcoal' }}">
                    {{ $lateToday }}
                </p>
                <span class="sm:hidden px-2 py-0.5 rounded-full text-xs font-extrabold shrink-0 {{ $lateDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-alertred/15 text-alertred' }}">
                    {{ $lateDiff > 0 ? '+' . $lateDiff : $lateDiff }} vs yest.
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-2.5 truncate">
                {{ $lateToday > 0 ? 'Arrived past grace period' : 'No late arrivals' }}
            </p>
        </div>

        <!-- Absent Today -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Absent Today</p>
                <span class="hidden sm:inline-flex px-2.5 py-0.5 rounded-full text-xs font-extrabold shrink-0 {{ $absentDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                    {{ $absentDiff > 0 ? '+' . $absentDiff : $absentDiff }} vs yest.
                </span>
            </div>
            <div class="flex items-baseline justify-between gap-2 mt-2">
                <p class="text-2xl sm:text-3xl font-extrabold leading-none {{ $absentToday > 0 ? 'text-amber-700' : 'text-charcoal' }}">
                    {{ $absentToday }}
                </p>
                <span class="sm:hidden px-2 py-0.5 rounded-full text-xs font-extrabold shrink-0 {{ $absentDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                    {{ $absentDiff > 0 ? '+' . $absentDiff : $absentDiff }} vs yest.
                </span>
            </div>
            <p class="text-xs sm:text-sm text-gray-500 mt-2.5 truncate">
                <strong class="text-charcoal">{{ $absentRate }}%</strong> absence rate
            </p>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 2. MIDDLE: 7-DAY ATTENDANCE TREND & HOURS SUMMARY                   -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-stretch">

        <!-- Left (8 cols): 7-Day Attendance Overview -->
        <div class="lg:col-span-8 bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 min-w-0 flex flex-col">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4 shrink-0">
                <div>
                    <h3 class="text-base font-bold text-charcoal">7-Day Attendance Trend</h3>
                    <p class="text-sm text-gray-500">On Time vs. Late check-ins over the past 7 days</p>
                </div>
                <div class="flex items-center gap-3 pt-0.5 sm:pt-0">
                    <a href="{{ route('admin.attendance') }}" class="text-sm font-semibold text-forest hover:underline">
                        Open Scanner &rarr;
                    </a>
                    <span class="text-gray-300 sm:hidden">&bull;</span>
                    <a href="{{ route('admin.reports', ['period' => 'weekly']) }}" class="text-sm font-semibold text-problue hover:underline">
                        Full Reports &rarr;
                    </a>
                </div>
            </div>
            <div class="relative flex-1 min-h-[230px] sm:min-h-[260px] w-full">
                <canvas id="attendanceTrendChart"></canvas>
            </div>
        </div>

        <!-- Right (4 cols): Logged Hours & Operational Insights -->
        <div class="lg:col-span-4 bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <h3 class="text-base font-bold text-charcoal pb-2.5 border-b border-gray-100">
                    Hours & Summary
                </h3>

                <!-- Today's Hours Logged -->
                <div class="p-3.5 rounded-xl bg-softbg border border-gray-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Logged Today</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $comparison['hours_diff'] >= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                            {{ $comparison['hours_diff'] >= 0 ? '+' : '' }}{{ number_format($comparison['hours_diff'], 1) }}h vs yest.
                        </span>
                    </div>
                    <div class="mt-1.5 flex items-baseline justify-between font-mono">
                        <span class="text-xl font-extrabold text-charcoal">{{ number_format($comparison['hours_today'], 1) }} hrs</span>
                        <span class="text-xs text-gray-500">Yest: {{ number_format($comparison['hours_yesterday'], 1) }}h</span>
                    </div>
                </div>

                <!-- Weekly Hours Total -->
                <div class="p-3.5 rounded-xl bg-softbg border border-gray-200/80">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-gray-500">This Week Total</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $weeklyHoursDiff >= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                            {{ $weeklyHoursDiff >= 0 ? '+' : '' }}{{ number_format($weeklyHoursDiff, 1) }}h vs last wk
                        </span>
                    </div>
                    <p class="mt-1.5 text-xl font-extrabold font-mono text-problue">
                        {{ number_format($weeklyHours, 1) }} hrs
                    </p>
                </div>
            </div>

            <!-- Actionable Operational Insights -->
            @if(!empty($insights))
                <div class="space-y-2">
                    @foreach(array_slice($insights, 0, 2) as $insight)
                        @php
                            $dotClass = match($insight['type'] ?? 'neutral') {
                                'positive' => 'bg-forest',
                                'warning'  => 'bg-amber-500',
                                'info'     => 'bg-problue',
                                default    => 'bg-gray-400',
                            };
                        @endphp
                        <div class="p-3 rounded-xl bg-forest/5 border border-forest/15 flex items-start gap-2.5 text-sm text-charcoal">
                            <span class="w-2 h-2 rounded-full {{ $dotClass }} mt-2 shrink-0"></span>
                            <p class="leading-snug">{{ $insight['text'] }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 3. BOTTOM: LATE ARRIVALS & ABSENT STAFF WATCHLIST                   -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 items-stretch">

        <!-- Late Arrivals Today -->
        <div x-data="{ expanded: false }" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-base font-bold text-charcoal truncate">Late Arrivals Today</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred text-xs font-bold shrink-0">
                        {{ $lateToday }}
                    </span>
                </div>
                <a href="{{ route('admin.attendance', ['range' => 'today', 'status' => 'late']) }}" class="text-sm font-semibold text-problue hover:underline shrink-0">
                    View Logs &rarr;
                </a>
            </div>

            @if($lateEmployees->isEmpty())
                <div class="mt-3 py-5 text-center rounded-xl bg-softbg border border-gray-200/80 px-4">
                    @if($totalPresentToday === 0)
                        <p class="text-sm font-medium text-gray-500">No staff clocked in yet.</p>
                    @else
                        <p class="text-sm font-semibold text-forest">All clocked-in staff arrived on time.</p>
                    @endif
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-1 lg:max-h-52 lg:overflow-y-auto lg:pr-1 custom-scrollbar">
                    @foreach($lateEmployees as $log)
                        <div
                            @if($loop->index >= 5) x-show="expanded" x-cloak @endif
                            class="py-3 flex items-center justify-between gap-3"
                        >
                            <div class="min-w-0">
                                <p class="text-sm sm:text-base font-bold text-charcoal truncate">
                                    {{ $log->employee->full_name ?? 'Employee' }}
                                </p>
                                <p class="text-xs text-gray-500 font-mono mt-0.5">
                                    In: {{ $log->time_in ? $log->time_in->format('h:i A') : '—' }}
                                    @if(!empty($log->late_display))
                                        <span class="text-alertred font-sans font-semibold">({{ $log->late_display }})</span>
                                    @endif
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred text-xs font-bold uppercase shrink-0">
                                Late
                            </span>
                        </div>
                    @endforeach
                </div>

                @if($lateEmployees->count() > 5)
                    <button
                        type="button"
                        @click="expanded = !expanded"
                        class="lg:hidden mt-2 pt-2 border-t border-gray-100 w-full text-center text-sm font-semibold text-problue hover:underline cursor-pointer"
                    >
                        <span x-show="!expanded">Show all {{ $lateEmployees->count() }} late arrivals</span>
                        <span x-show="expanded" x-cloak>Show fewer</span>
                    </button>
                @endif
            @endif
        </div>

        <!-- Absent Staff Today -->
        <div x-data="{ expanded: false }" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 shrink-0">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="text-base font-bold text-charcoal truncate">Absent Staff Today</h3>
                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold shrink-0">
                        {{ $absentToday }}
                    </span>
                </div>
                <a href="{{ route('admin.schedules') }}" class="text-sm font-semibold text-forest hover:underline shrink-0">
                    Check Roster &rarr;
                </a>
            </div>

            @if($absentEmployees->isEmpty())
                <div class="mt-3 py-5 text-center rounded-xl bg-softbg border border-gray-200/80 px-4">
                    <p class="text-sm font-semibold text-charcoal">No absences right now.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-1 lg:max-h-52 lg:overflow-y-auto lg:pr-1 custom-scrollbar">
                    @foreach($absentEmployees as $emp)
                        @php
                            $sched = $emp->today_schedule ?? null;
                            $shiftWindow = $sched
                                ? \Carbon\Carbon::parse($sched->start_time)->format('g:i A') . ' – ' . \Carbon\Carbon::parse($sched->end_time)->format('g:i A')
                                : 'Scheduled Today';
                        @endphp
                        <div
                            @if($loop->index >= 5) x-show="expanded" x-cloak @endif
                            class="py-3 flex items-center justify-between gap-3"
                        >
                            <div class="min-w-0">
                                <p class="text-sm sm:text-base font-bold text-charcoal truncate">{{ $emp->full_name }}</p>
                                <p class="text-xs text-gray-500 font-mono mt-0.5">
                                    Shift: {{ $shiftWindow }}
                                </p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold uppercase shrink-0">
                                Absent
                            </span>
                        </div>
                    @endforeach
                </div>

                @if($absentEmployees->count() > 5)
                    <button
                        type="button"
                        @click="expanded = !expanded"
                        class="lg:hidden mt-2 pt-2 border-t border-gray-100 w-full text-center text-sm font-semibold text-forest hover:underline cursor-pointer"
                    >
                        <span x-show="!expanded">Show all {{ $absentEmployees->count() }} absent staff</span>
                        <span x-show="expanded" x-cloak>Show fewer</span>
                    </button>
                @endif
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
                        label: 'On Time',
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
                        labels: { boxWidth: 12, font: { size: 12 } }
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
