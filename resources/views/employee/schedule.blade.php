@extends('layouts.employee')

@section('title', 'My Schedule')
@section('page-title', 'My Schedule')

@section('content')
@php
    $employee = $employee ?? \App\Models\Employee::where('user_id', auth()->id())->first();

    $getField = function ($source, array $keys) {
        if (empty($source)) {
            return null;
        }
        foreach ($keys as $key) {
            $val = is_array($source) ? ($source[$key] ?? null) : ($source->{$key} ?? null);
            if (!blank($val)) {
                return $val;
            }
        }
        return null;
    };

    $rawSchedules = collect($schedules ?? []);
    if ($rawSchedules->isEmpty() && $employee) {
        if ($employee->relationLoaded('schedules')) {
            $rawSchedules = $employee->schedules;
        } elseif (method_exists($employee, 'schedules')) {
            $rawSchedules = $employee->schedules()->get();
        } elseif (class_exists(\App\Models\Schedule::class)) {
            $rawSchedules = \App\Models\Schedule::where('employee_id', $employee->id)->get();
        } elseif (class_exists(\App\Models\EmployeeSchedule::class)) {
            $rawSchedules = \App\Models\EmployeeSchedule::where('employee_id', $employee->id)->get();
        } else {
            try {
                $rawSchedules = \Illuminate\Support\Facades\DB::table('schedules')
                    ->where('employee_id', $employee->id)
                    ->get();
            } catch (\Throwable $e) {
                $rawSchedules = collect();
            }
        }
    }

    $fallbackSchedules = $rawSchedules->keyBy(function ($s) use ($getField) {
        $day = $getField($s, ['day_of_week', 'day', 'weekday']) ?? '';
        return strtolower(trim((string) $day));
    });

    $formatTime = function ($value) {
        if (blank($value)) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse($value)->format('g:i A');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    };

    $resolveShiftTimes = function ($item) use ($getField, $formatTime, $fallbackSchedules) {
        if (empty($item)) {
            return [null, null];
        }

        $start = trim((string) ($getField($item, ['start_formatted', 'time_in_formatted', 'formatted_start']) ?? ''));
        $end   = trim((string) ($getField($item, ['end_formatted', 'time_out_formatted', 'formatted_end']) ?? ''));

        if ($start === '' || $end === '') {
            $schedObj = $getField($item, ['schedule', 'shift']);
            $dayName  = $getField($item, ['day_name', 'day_of_week', 'day']);
            $dbSlot   = $dayName ? $fallbackSchedules->get(strtolower(trim((string) $dayName))) : null;

            $startKeys = ['start_time', 'time_in', 'shift_start', 'start', 'in_time'];
            $endKeys   = ['end_time', 'time_out', 'shift_end', 'end', 'out_time'];

            $rawStart = $getField($item, $startKeys)
                ?? $getField($schedObj, $startKeys)
                ?? $getField($dbSlot, $startKeys);

            $rawEnd = $getField($item, $endKeys)
                ?? $getField($schedObj, $endKeys)
                ?? $getField($dbSlot, $endKeys);

            $start = $start !== '' ? $start : ($formatTime($rawStart) ?? '');
            $end   = $end !== '' ? $end : ($formatTime($rawEnd) ?? '');
        }

        return [$start !== '' ? $start : null, $end !== '' ? $end : null];
    };

    $weekStart = now()->startOfWeek(\Carbon\Carbon::MONDAY);
    $weekEnd   = $weekStart->copy()->addDays(5);

    $dayOffsets = [
        'monday'    => 0,
        'tuesday'   => 1,
        'wednesday' => 2,
        'thursday'  => 3,
        'friday'    => 4,
        'saturday'  => 5,
    ];

    $resolveSlotDate = function ($slot) use ($getField, $weekStart, $dayOffsets) {
        $formatted = $getField($slot, ['date_formatted', 'formatted_date']);
        if (!blank($formatted)) {
            return (string) $formatted;
        }

        $rawDate = $getField($slot, ['date', 'shift_date']);
        if (!blank($rawDate)) {
            try {
                return \Carbon\Carbon::parse($rawDate)->format('M d, Y');
            } catch (\Throwable $e) {
                return (string) $rawDate;
            }
        }

        $dayKey = strtolower(trim((string) ($getField($slot, ['day_name', 'day_of_week', 'day']) ?? '')));
        if (isset($dayOffsets[$dayKey])) {
            return $weekStart->copy()->addDays($dayOffsets[$dayKey])->format('M d, Y');
        }

        return '—';
    };

    $filteredRoster = collect($weeklyRoster ?? [])
        ->reject(fn ($slot) => strtolower(trim((string) ($getField($slot, ['day_name', 'day_of_week', 'day']) ?? ''))) === 'sunday')
        ->values();

    $activeNextShift = (!empty($nextShift) && strtolower(trim((string) ($getField($nextShift, ['day_name', 'day_of_week', 'day']) ?? ''))) !== 'sunday')
        ? $nextShift
        : null;

    [$nextStart, $nextEnd] = $resolveShiftTimes($activeNextShift);
@endphp

<div class="space-y-4 sm:space-y-5">

    <!-- =================================================================== -->
    <!-- UNIFIED WEEK SUMMARY & NEXT SHIFT BAR                               -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
        <div class="min-w-0">
            <h2 class="text-base font-bold text-charcoal">Weekly Work Roster</h2>
            <p class="text-xs text-gray-500 mt-0.5">
                {{ $weekStart->format('M d') }} – {{ $weekEnd->format('M d, Y') }} (Mon–Sat)
            </p>
        </div>

        <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-stretch sm:items-center gap-2 min-w-0">
            <!-- Assigned Days Pill -->
            <div class="min-w-0 px-3.5 py-2 rounded-xl bg-softbg border border-gray-200/90 flex flex-col sm:flex-row sm:items-center justify-center sm:justify-start gap-0.5 sm:gap-2">
                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-gray-400">
                    Assigned
                </span>
                <span class="text-xs sm:text-sm font-extrabold text-charcoal leading-tight">
                    {{ $assignedDaysCount }} {{ \Illuminate\Support\Str::plural('Shift', $assignedDaysCount) }}
                </span>
            </div>

            <!-- Next Upcoming Shift Pill -->
            @if($activeNextShift)
                @php
                    $nextDayName = (string) ($getField($activeNextShift, ['day_name', 'day_of_week', 'day']) ?? '');
                    $nextBadge   = (string) ($getField($activeNextShift, ['badge']) ?? 'Upcoming');
                @endphp
                <div class="min-w-0 px-3.5 py-2 rounded-xl bg-forest/10 border border-forest/20 flex flex-col sm:flex-row sm:items-center justify-center sm:justify-start gap-0.5 sm:gap-2">
                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-forest">
                        Next &bull; {{ $nextBadge }}
                    </span>
                    <span class="font-mono text-xs font-extrabold text-charcoal leading-tight truncate">
                        {{ substr($nextDayName, 0, 3) }}
                        @if($nextStart && $nextEnd)
                            &bull; {{ $nextStart }} – {{ $nextEnd }}
                        @endif
                    </span>
                </div>
            @endif
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- WEEKLY SCHEDULE CONTAINER (MON–SAT)                                 -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- MOBILE VIEW: STACKED DAY CARDS -->
        <div class="md:hidden divide-y divide-gray-200">
            @foreach($filteredRoster as $slot)
                @php
                    $dayName   = (string) ($getField($slot, ['day_name', 'day_of_week', 'day']) ?? '');
                    $isToday   = (bool) ($getField($slot, ['is_today']) ?? false);
                    $hasShift  = (bool) ($getField($slot, ['has_shift']) ?? false);
                    $graceMins = $getField($slot, ['grace_minutes']) ?? 15;
                    $dateLabel = $resolveSlotDate($slot);
                    [$startStr, $endStr] = $resolveShiftTimes($slot);
                @endphp
                <div class="p-3.5 sm:p-4 flex items-center justify-between gap-3 {{ $isToday ? 'bg-forest/5' : ($hasShift ? 'bg-white' : 'bg-gray-50/50') }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <!-- 3-Letter Day Badge -->
                        <div class="w-11 h-11 rounded-xl flex flex-col items-center justify-center shrink-0 font-extrabold text-xs uppercase border
                            {{ $isToday
                                ? 'bg-forest text-white border-forest shadow-2xs'
                                : ($hasShift
                                    ? 'bg-forest/10 text-forest border-forest/20'
                                    : 'bg-gray-100 text-gray-400 border-gray-200/80') }}">
                            <span>{{ substr($dayName, 0, 3) }}</span>
                        </div>

                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="font-bold text-sm {{ $hasShift || $isToday ? 'text-charcoal' : 'text-gray-500' }} truncate">
                                    {{ $dayName }}
                                </p>
                                @if($isToday)
                                    <span class="px-2 py-0.5 rounded-full bg-forest text-white text-[10px] font-bold uppercase shrink-0">
                                        Today
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $dateLabel }}</p>
                        </div>
                    </div>

                    <div class="text-right shrink-0">
                        @if($hasShift)
                            @if($startStr && $endStr)
                                <p class="font-mono text-xs font-extrabold text-charcoal">
                                    <span class="text-[10px] font-sans font-bold uppercase text-forest mr-1">In</span>{{ $startStr }}
                                </p>
                                <p class="font-mono text-xs font-extrabold text-charcoal mt-0.5">
                                    <span class="text-[10px] font-sans font-bold uppercase text-problue mr-1">Out</span>{{ $endStr }}
                                </p>
                            @else
                                <p class="text-xs font-extrabold text-forest">Scheduled</p>
                            @endif
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                Grace: {{ $graceMins }} mins
                            </p>
                        @else
                            <span class="inline-block px-2.5 py-1 rounded-full bg-gray-100 text-gray-400 text-[11px] font-semibold">
                                Rest Day
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- DESKTOP VIEW: SYMMETRICAL WEEKLY SCHEDULE TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full table-fixed border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-500 font-bold">
                        <th class="w-[22%] px-6 py-3.5 text-left">Day</th>
                        <th class="w-[16%] px-4 py-3.5 text-center">Date</th>
                        <th class="w-[15%] px-4 py-3.5 text-center">Time In</th>
                        <th class="w-[15%] px-4 py-3.5 text-center">Time Out</th>
                        <th class="w-[16%] px-4 py-3.5 text-center">Grace Period</th>
                        <th class="w-[16%] px-6 py-3.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @foreach($filteredRoster as $slot)
                        @php
                            $dayName   = (string) ($getField($slot, ['day_name', 'day_of_week', 'day']) ?? '');
                            $isToday   = (bool) ($getField($slot, ['is_today']) ?? false);
                            $hasShift  = (bool) ($getField($slot, ['has_shift']) ?? false);
                            $graceMins = $getField($slot, ['grace_minutes']) ?? 15;
                            $dateLabel = $resolveSlotDate($slot);
                            [$startStr, $endStr] = $resolveShiftTimes($slot);
                        @endphp
                        <tr class="{{ $isToday ? 'bg-forest/5' : ($hasShift ? 'hover:bg-softbg/60' : 'bg-gray-50/40 hover:bg-softbg/40') }} transition">
                            <td class="px-6 py-3.5 text-left whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <span class="font-bold {{ $hasShift || $isToday ? 'text-charcoal' : 'text-gray-500' }}">
                                        {{ $dayName }}
                                    </span>
                                    @if($isToday)
                                        <span class="px-2 py-0.5 rounded-full bg-forest text-white text-[10px] font-bold uppercase">
                                            Today
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center text-xs text-gray-500 whitespace-nowrap">
                                {{ $dateLabel }}
                            </td>
                            <td class="px-4 py-3.5 text-center font-mono text-xs whitespace-nowrap">
                                @if($hasShift && $startStr)
                                    <span class="font-bold text-charcoal">{{ $startStr }}</span>
                                @else
                                    <span class="text-gray-300 font-sans font-normal">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center font-mono text-xs whitespace-nowrap">
                                @if($hasShift && $endStr)
                                    <span class="font-bold text-charcoal">{{ $endStr }}</span>
                                @else
                                    <span class="text-gray-300 font-sans font-normal">&mdash;</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center text-xs text-gray-500 whitespace-nowrap">
                                {{ $hasShift ? $graceMins . ' mins' : '—' }}
                            </td>
                            <td class="px-6 py-3.5 text-center whitespace-nowrap">
                                @if($hasShift)
                                    <span class="inline-block px-2.5 py-1 rounded-full bg-forest/10 border border-forest/20 text-forest text-xs font-bold">
                                        Scheduled
                                    </span>
                                @else
                                    <span class="inline-block px-2.5 py-1 rounded-full bg-gray-100 text-gray-400 text-xs font-semibold">
                                        Rest Day
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    </div>

</div>
@endsection
