@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
<div class="space-y-4 sm:space-y-5 min-w-0">

    <!-- =================================================================== -->
    <!-- 1. 4 CORE KPI CARDS                                                 -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">

        <!-- Clocked In Today -->
        <div class="bg-white rounded-2xl shadow-sm border-2 border-forest/30 p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-forest truncate">Clocked In</p>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full bg-forest/10 text-forest text-[10px] font-extrabold shrink-0">
                    {{ $attendanceRate }}%
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-forest mt-1.5">
                {{ $totalPresentToday }}
                <span class="text-xs sm:text-sm font-semibold text-gray-400">/ {{ $totalEmployees }}</span>
            </p>
            <p class="text-[11px] text-gray-500 mt-1 truncate">
                <strong class="text-charcoal">{{ $onDutyNowCount }}</strong> on duty &bull;
                <strong class="text-charcoal">{{ $completedShiftCount }}</strong> out
            </p>
        </div>

        <!-- On Time Today -->
        <div class="bg-white rounded-2xl shadow-sm border-2 border-problue/30 p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-problue truncate">On Time</p>
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full bg-problue/10 text-problue text-[10px] font-extrabold shrink-0">
                    {{ $punctualityRate }}%
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-charcoal mt-1.5">{{ $onTimeToday }}</p>
            <p class="text-[11px] text-gray-500 mt-1 truncate">
                @if($unscheduledToday > 0)
                    Includes <strong class="text-forest">{{ $unscheduledToday }}</strong> flexible
                @else
                    <strong class="text-charcoal">{{ number_format($weeklyHours, 1) }}</strong> hrs this wk
                @endif
            </p>
        </div>

        <!-- Late Today -->
        <div class="bg-white rounded-2xl shadow-sm border-2 border-alertred/30 p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-alertred truncate">Late Today</p>
                @php $lateDiff = $comparison['metrics'][2]['diff'] ?? 0; @endphp
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $lateDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-alertred/15 text-alertred' }}">
                    {{ $lateDiff > 0 ? '+' . $lateDiff : $lateDiff }} yest.
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-alertred mt-1.5">{{ $lateToday }}</p>
            <p class="text-[11px] text-gray-500 mt-1 truncate">Past grace period</p>
        </div>

        <!-- Absent Today -->
        <div class="bg-white rounded-2xl shadow-sm border-2 border-amber-400/50 p-3.5 sm:p-5">
            <div class="flex items-center justify-between gap-1.5">
                <p class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-amber-700 truncate">Absent Today</p>
                @php $absentDiff = $comparison['metrics'][3]['diff'] ?? 0; @endphp
                <span class="px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $absentDiff <= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                    {{ $absentDiff > 0 ? '+' . $absentDiff : $absentDiff }} yest.
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-charcoal mt-1.5">{{ $absentToday }}</p>
            <p class="text-[11px] text-gray-500 mt-1 truncate">
                Roster: <strong class="text-charcoal">{{ $scheduledTodayCount }}</strong> staff
            </p>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 2. UNIFIED TODAY VS. YESTERDAY COMPARISON & KEY INSIGHT             -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-charcoal">Today vs. Yesterday Comparison</h3>
                <p class="text-xs text-gray-500">
                    <span class="font-semibold text-forest">Today ({{ $comparison['today_label'] }})</span> vs.
                    <span class="font-semibold text-gray-600">Yesterday ({{ $comparison['yesterday_label'] }})</span>
                </p>
            </div>

            <!-- Weekly Hours Quick Pill -->
            <div class="text-xs bg-softbg border border-gray-200 rounded-xl px-3 py-1.5 font-medium text-gray-600">
                Week Total: <strong class="font-mono text-charcoal">{{ number_format($weeklyHours, 1) }} hrs</strong>
                <span class="text-[11px] font-semibold {{ $weeklyHoursDiff >= 0 ? 'text-forest' : 'text-amber-700' }}">
                    ({{ $weeklyHoursDiff >= 0 ? '+' : '' }}{{ number_format($weeklyHoursDiff, 1) }}h)
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 mt-4 items-center">
            <!-- Left (6 cols): Compact 2x2 Comparison Grid + Single Key Takeaway -->
            <div class="lg:col-span-6 space-y-3">
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach($comparison['metrics'] as $metric)
                        @php
                            $diff   = $metric['diff'];
                            $isGood = $metric['positive'] === 'up' ? $diff > 0 : $diff < 0;
                            $deltaClass = $diff === 0
                                ? 'bg-gray-100 text-gray-600'
                                : ($isGood ? 'bg-success/15 text-forest' : 'bg-alertred/15 text-alertred');
                            $deltaLabel = $diff === 0 ? '0' : ($diff > 0 ? "+{$diff}" : "{$diff}");
                        @endphp
                        <div class="p-3 rounded-xl bg-softbg/80 border border-gray-200/80">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[11px] font-bold text-gray-600 truncate">{{ $metric['label'] }}</span>
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $deltaClass }}">
                                    {{ $deltaLabel }}
                                </span>
                            </div>
                            <div class="mt-1.5 flex items-baseline justify-between font-mono">
                                <span class="text-base sm:text-lg font-extrabold text-forest">
                                    {{ $metric['today'] }} <span class="font-sans text-[10px] font-normal text-gray-400">today</span>
                                </span>
                                <span class="text-xs text-gray-500">
                                    vs <strong>{{ $metric['yesterday'] }}</strong>
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Logged Hours Comparison Strip -->
                <div class="px-3.5 py-2.5 rounded-xl bg-problue/5 border border-problue/20 flex items-center justify-between gap-2 text-xs">
                    <span class="font-bold text-charcoal">Hours Logged</span>
                    <div class="flex items-center gap-2 font-mono">
                        <span class="text-gray-500">Yest: <strong>{{ number_format($comparison['hours_yesterday'], 1) }}h</strong></span>
                        <span class="text-gray-300">&rarr;</span>
                        <span class="text-problue font-bold">Today: {{ number_format($comparison['hours_today'], 1) }}h</span>
                        <span class="px-1.5 py-0.5 rounded-full font-sans text-[10px] font-extrabold {{ $comparison['hours_diff'] >= 0 ? 'bg-success/15 text-forest' : 'bg-amber-500/20 text-amber-800' }}">
                            {{ $comparison['hours_diff'] >= 0 ? '+' : '' }}{{ number_format($comparison['hours_diff'], 1) }}h
                        </span>
                    </div>
                </div>

                <!-- Single Concise Operational Takeaway -->
                @if(!empty($insights[0]))
                    <div class="px-3.5 py-2.5 rounded-xl bg-forest/5 border border-forest/15 flex items-start gap-2 text-xs text-charcoal">
                        <span class="w-2 h-2 rounded-full bg-forest mt-1.5 shrink-0"></span>
                        <p class="leading-relaxed">
                            <strong class="text-forest">Insight:</strong> {{ $insights[0]['text'] }}
                        </p>
                    </div>
                @endif
            </div>

            <!-- Right (6 cols): Grouped Bar Chart -->
            <div class="lg:col-span-6 bg-softbg/50 border border-gray-200/80 rounded-xl p-3 sm:p-4 min-w-0">
                <div class="relative h-48 sm:h-52 w-full">
                    <canvas id="todayVsYesterdayChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- 3. DAILY WATCHLIST: WHO IS LATE OR ABSENT TODAY                     -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 items-stretch">

        <!-- Late Today List -->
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
                <div class="mt-3 py-5 text-center rounded-xl bg-success/10 border border-forest/20 px-4">
                    <p class="text-xs sm:text-sm font-bold text-forest">No late arrivals today</p>
                    <p class="text-[11px] text-gray-500 mt-0.5">Everyone who clocked in arrived within grace period.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-1 max-h-44 overflow-y-auto pr-1 custom-scrollbar">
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
                            <span class="px-2.5 py-0.5 rounded-full bg-alertred text-white text-[10px] font-bold uppercase shrink-0">
                                Late
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Absent Today List -->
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
                <div class="mt-3 py-5 text-center rounded-xl bg-softbg border border-gray-200 px-4">
                    <p class="text-xs sm:text-sm font-bold text-charcoal">No unexcused absences right now</p>
                    <p class="text-[11px] text-gray-500 mt-0.5">All staff whose shifts have started are accounted for.</p>
                </div>
            @else
                <div class="divide-y divide-gray-100 mt-1 max-h-44 overflow-y-auto pr-1 custom-scrollbar">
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
                            <span class="px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred border border-alertred/30 text-[10px] font-bold uppercase shrink-0">
                                Absent
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 4. 7-DAY ATTENDANCE TREND CHART                                     -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-charcoal">7-Day Attendance Overview</h3>
                <p class="text-xs text-gray-500">On-Time / Present vs. Late arrivals over the past 7 days</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.attendance') }}" class="text-xs font-semibold text-forest hover:underline">
                    Scanner &rarr;
                </a>
                <a href="{{ route('admin.reports', ['period' => 'weekly']) }}" class="text-xs font-semibold text-problue hover:underline">
                    Reports &rarr;
                </a>
            </div>
        </div>
        <div class="relative h-48 sm:h-52 w-full">
            <canvas id="attendanceTrendChart"></canvas>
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
        const compCtx = document.getElementById('todayVsYesterdayChart').getContext('2d');
        new Chart(compCtx, {
            type: 'bar',
            data: {
                labels: ['Clocked In', 'On Time', 'Late', 'Absent'],
                datasets: [
                    {
                        label: 'Yesterday ({{ $comparison["yesterday_label"] }})',
                        data: [
                            {{ $comparison['metrics'][0]['yesterday'] }},
                            {{ $comparison['metrics'][1]['yesterday'] }},
                            {{ $comparison['metrics'][2]['yesterday'] }},
                            {{ $comparison['metrics'][3]['yesterday'] }}
                        ],
                        backgroundColor: '#94a3b8',
                        borderRadius: 6,
                    },
                    {
                        label: 'Today ({{ $comparison["today_label"] }})',
                        data: [
                            {{ $comparison['metrics'][0]['today'] }},
                            {{ $comparison['metrics'][1]['today'] }},
                            {{ $comparison['metrics'][2]['today'] }},
                            {{ $comparison['metrics'][3]['today'] }}
                        ],
                        backgroundColor: '#166534',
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