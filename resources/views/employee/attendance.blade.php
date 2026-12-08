@extends('layouts.employee')

@section('title', 'My Attendance')
@section('page-title', 'My Attendance History')

@section('content')
@php
    $period  = $period ?? request()->get('period', 'month');
    $status  = $status ?? request()->get('status', '');
    $summary = array_merge([
        'total_days'  => 0,
        'on_time'     => 0,
        'late'        => 0,
        'total_hours' => 0,
    ], $summary ?? []);
@endphp

<div class="space-y-4 sm:space-y-5">

    <!-- =================================================================== -->
    <!-- FILTER BAR (PERIOD TABS + STATUS FILTER)                            -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-3.5 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <!-- Period Switcher -->
        <div class="grid grid-cols-3 sm:flex items-center gap-2">
            <a
                href="{{ route('employee.attendance', ['period' => 'week', 'status' => $status]) }}"
                class="justify-center px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition inline-flex items-center
                    {{ $period === 'week' ? 'bg-forest text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                This Week
            </a>
            <a
                href="{{ route('employee.attendance', ['period' => 'month', 'status' => $status]) }}"
                class="justify-center px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition inline-flex items-center
                    {{ $period === 'month' ? 'bg-forest text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                This Month
            </a>
            <a
                href="{{ route('employee.attendance', ['period' => 'all', 'status' => $status]) }}"
                class="justify-center px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition inline-flex items-center
                    {{ $period === 'all' ? 'bg-forest text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                All History
            </a>
        </div>

        <!-- Status Filter -->
        <form method="GET" action="{{ route('employee.attendance') }}" class="flex items-center gap-2">
            <input type="hidden" name="period" value="{{ $period }}">
            <select
                name="status"
                onchange="this.form.submit()"
                aria-label="Filter by attendance status"
                class="w-full sm:w-auto px-3.5 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm font-semibold text-charcoal focus:bg-white focus:outline-none focus:border-forest transition cursor-pointer"
            >
                <option value="">All Statuses</option>
                <option value="present" {{ $status === 'present' ? 'selected' : '' }}>On Time</option>
                <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Late</option>
                <option value="undertime" {{ $status === 'undertime' ? 'selected' : '' }}>Undertime</option>
                <option value="absent" {{ $status === 'absent' ? 'selected' : '' }}>Absent</option>
                <option value="unscheduled" {{ $status === 'unscheduled' ? 'selected' : '' }}>Unscheduled</option>
            </select>

            @if(!blank($status))
                <a
                    href="{{ route('employee.attendance', ['period' => $period]) }}"
                    title="Reset status filter"
                    class="px-2.5 py-2 rounded-xl bg-softbg hover:bg-gray-200 border border-gray-300 text-xs font-bold text-gray-500 hover:text-charcoal transition shrink-0"
                >
                    ✕
                </a>
            @endif
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- 4 KPI SUMMARY CARDS                                                 -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Days Logged</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-charcoal mt-1">
                {{ (int) $summary['total_days'] }}
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Recorded shifts</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">On Time</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-forest mt-1">
                {{ (int) $summary['on_time'] }}
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Punctual arrivals</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Late Arrivals</span>
            <p class="text-2xl sm:text-3xl font-extrabold {{ (int) $summary['late'] > 0 ? 'text-amber-600' : 'text-charcoal' }} mt-1">
                {{ (int) $summary['late'] }}
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Late check-ins</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Total Hours</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-problue mt-1">
                {{ number_format((float) $summary['total_hours'], 2) }} <span class="text-xs font-bold text-gray-400">hrs</span>
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Logged duration</p>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- ATTENDANCE HISTORY CONTAINER                                        -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- MOBILE VIEW: STACKED LOG CARDS -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($logs as $log)
                @php
                    $st = strtolower(trim((string) ($log->status ?? 'present')));
                    [$statusLabel, $badgeClass] = match ($st) {
                        'late'        => ['Late', 'bg-amber-500/15 border border-amber-500/25 text-amber-800'],
                        'absent'      => ['Absent', 'bg-alertred/15 border border-alertred/25 text-alertred'],
                        'undertime'   => ['Undertime', 'bg-problue/15 border border-problue/25 text-problue'],
                        'unscheduled' => ['Unscheduled', 'bg-emerald-500/15 border border-forest/20 text-forest'],
                        default       => ['On Time', 'bg-forest/10 border border-forest/20 text-forest'],
                    };

                    $dateObj    = $log->date ? \Carbon\Carbon::parse($log->date) : null;
                    $timeInObj  = $log->time_in ? \Carbon\Carbon::parse($log->time_in) : null;
                    $timeOutObj = $log->time_out ? \Carbon\Carbon::parse($log->time_out) : null;
                    $hoursVal   = (float) ($log->total_hours ?? 0);
                @endphp
                <div class="p-3.5 sm:p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-charcoal truncate">
                                {{ $dateObj ? $dateObj->format('D, M d, Y') : '—' }}
                            </p>
                            <p class="text-[11px] text-gray-400 font-semibold mt-0.5">
                                Verified via <span class="uppercase text-gray-500">{{ $log->method ?? 'Terminal' }}</span>
                            </p>
                        </div>

                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $badgeClass }}">
                                {{ $statusLabel }}
                            </span>
                            @if(($log->undertime_minutes ?? 0) > 0 && $st !== 'undertime')
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/15 text-amber-800">
                                    -{{ $log->undertime_minutes }}m UT
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center">
                        <div class="bg-softbg border border-gray-200/70 rounded-xl py-1.5 px-1.5">
                            <span class="block text-[10px] uppercase tracking-wider text-gray-400 font-bold">Time In</span>
                            <span class="block font-mono text-xs font-bold text-charcoal mt-0.5">
                                {{ $timeInObj ? $timeInObj->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg border border-gray-200/70 rounded-xl py-1.5 px-1.5">
                            <span class="block text-[10px] uppercase tracking-wider text-gray-400 font-bold">Time Out</span>
                            <span class="block font-mono text-xs font-bold {{ !$timeOutObj && $timeInObj ? 'text-forest' : 'text-charcoal' }} mt-0.5">
                                {{ $timeOutObj ? $timeOutObj->format('h:i A') : ($timeInObj ? 'Active' : '—') }}
                            </span>
                        </div>
                        <div class="bg-softbg border border-gray-200/70 rounded-xl py-1.5 px-1.5">
                            <span class="block text-[10px] uppercase tracking-wider text-gray-400 font-bold">Hours</span>
                            <span class="block font-mono text-xs font-bold text-problue mt-0.5">
                                {{ $hoursVal > 0 ? number_format($hoursVal, 2) . 'h' : '—' }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center text-sm text-gray-500">
                    No attendance records found for this filter.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: ATTENDANCE HISTORY TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-500 font-bold">
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Time In</th>
                        <th class="px-5 py-3.5">Time Out</th>
                        <th class="px-5 py-3.5">Total Hours</th>
                        <th class="px-5 py-3.5 text-center">Method</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($logs as $log)
                        @php
                            $st = strtolower(trim((string) ($log->status ?? 'present')));
                            [$statusLabel, $badgeClass] = match ($st) {
                                'late'        => ['Late', 'bg-amber-500/15 border border-amber-500/25 text-amber-800'],
                                'absent'      => ['Absent', 'bg-alertred/15 border border-alertred/25 text-alertred'],
                                'undertime'   => ['Undertime', 'bg-problue/15 border border-problue/25 text-problue'],
                                'unscheduled' => ['Unscheduled', 'bg-emerald-500/15 border border-forest/20 text-forest'],
                                default       => ['On Time', 'bg-forest/10 border border-forest/20 text-forest'],
                            };

                            $dateObj    = $log->date ? \Carbon\Carbon::parse($log->date) : null;
                            $timeInObj  = $log->time_in ? \Carbon\Carbon::parse($log->time_in) : null;
                            $timeOutObj = $log->time_out ? \Carbon\Carbon::parse($log->time_out) : null;
                            $hoursVal   = (float) ($log->total_hours ?? 0);
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-bold whitespace-nowrap">
                                {{ $dateObj ? $dateObj->format('D, M d, Y') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $timeInObj ? $timeInObj->format('h:i A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                @if($timeOutObj)
                                    {{ $timeOutObj->format('h:i A') }}
                                @elseif($timeInObj)
                                    <span class="font-sans font-bold text-forest">Active</span>
                                @else
                                    <span class="text-gray-300 font-sans">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-problue whitespace-nowrap">
                                {{ $hoursVal > 0 ? number_format($hoursVal, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                <span class="inline-block px-2 py-0.5 rounded-md bg-softbg border border-gray-200 font-mono text-[11px] font-bold uppercase text-gray-600">
                                    {{ $log->method ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold {{ $badgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                    @if(($log->undertime_minutes ?? 0) > 0 && $st !== 'undertime')
                                        <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/15 text-amber-800">
                                            -{{ $log->undertime_minutes }}m UT
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                                No attendance records found for this filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-4 sm:px-5 py-3.5 border-t border-gray-200 bg-gray-50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
