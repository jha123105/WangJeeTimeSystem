@extends('layouts.app')

@section('title', 'Schedules')
@section('page-title', 'Schedule Board')

@section('content')
@php
    $search              = $search ?? trim((string) request()->get('search', ''));
    $daysOfWeek          = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $allEmployees        = $allEmployees ?? $employees;
    $todayName           = $todayName ?? now()->format('l');
    $tomorrowName        = now()->addDay()->format('l');
    $todayIsOperating    = in_array($todayName, $daysOfWeek, true);
    $tomorrowIsOperating = in_array($tomorrowName, $daysOfWeek, true);
    $defaultDispatchDays = $todayIsOperating ? [$todayName] : ['Monday'];
    $todayScheduledCount = $todayScheduledCount ?? 0;
    $allIds              = $allEmployees->pluck('id')->map(fn ($id) => (string) $id)->values()->all();

    $searchableStaff = $allEmployees->map(fn ($emp) => [
        'id'       => (string) $emp->id,
        'name'     => mb_strtolower((string) $emp->full_name),
        'position' => mb_strtolower((string) ($emp->position ?? '')),
    ])->values()->all();

    $weekStart = now()->startOfWeek(\Carbon\Carbon::MONDAY);
    $weekDaysMeta = collect($daysOfWeek)->map(function ($day, $idx) use ($weekStart) {
        $date = $weekStart->copy()->addDays($idx);
        return [
            'name'        => $day,
            'short'       => substr($day, 0, 3),
            'date_label'  => $date->format('M d'),
            'is_today'    => $date->isToday(),
            'is_tomorrow' => $date->isTomorrow(),
        ];
    })->values()->all();

    $schedulesIndexUrl = \Illuminate\Support\Facades\Route::has('admin.schedules.index')
        ? route('admin.schedules.index')
        : (\Illuminate\Support\Facades\Route::has('admin.schedules') ? route('admin.schedules') : url('/admin/schedules'));

    $schedulesStoreUrl = \Illuminate\Support\Facades\Route::has('admin.schedules.store')
        ? route('admin.schedules.store')
        : url('/admin/schedules');

    $schedulesCopyUrl = \Illuminate\Support\Facades\Route::has('admin.schedules.copy')
        ? route('admin.schedules.copy')
        : url('/admin/schedules/copy');
@endphp

<div x-data="dailyScheduleBoard({
    allIds: {{ \Illuminate\Support\Js::from($allIds) }},
    searchableStaff: {{ \Illuminate\Support\Js::from($searchableStaff) }},
    daysOfWeek: {{ \Illuminate\Support\Js::from($daysOfWeek) }},
    todayName: '{{ $todayIsOperating ? $todayName : 'Monday' }}',
    tomorrowName: '{{ $tomorrowIsOperating ? $tomorrowName : 'Monday' }}',
    defaultDispatchDays: {{ \Illuminate\Support\Js::from($defaultDispatchDays) }}
})" class="space-y-4 sm:space-y-5 min-w-0">

    <!-- Flash Banners -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-success text-white shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-semibold text-sm">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-alertred text-white shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
            </svg>
            <span class="font-semibold text-sm">{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-alertred text-white shadow-sm">
            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- UNIFIED SCHEDULE COMMAND BAR                                        -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 space-y-3.5">

        <!-- Row 1: Duty Summary Badges + Primary Roster Actions -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-stretch sm:items-center gap-2.5 min-w-0">
                <div class="min-w-0 px-3 sm:px-3.5 py-2.5 rounded-xl bg-forest/10 border border-forest/20 flex flex-col sm:flex-row sm:items-center justify-center sm:justify-start gap-0.5 sm:gap-2.5">
                    <span class="text-xs font-bold uppercase tracking-wider text-forest truncate">
                        {{ $todayIsOperating ? 'Duty • ' . substr($todayName, 0, 3) : substr($todayName, 0, 3) }}
                    </span>
                    @if($todayIsOperating)
                        <span class="text-sm sm:text-base font-extrabold text-charcoal leading-tight">
                            {{ $todayScheduledCount }}<span class="font-normal text-gray-500">/{{ $allEmployees->count() }} Staff</span>
                        </span>
                    @else
                        <span class="text-sm font-bold text-gray-600 leading-tight">Rest Day</span>
                    @endif
                </div>

                <div class="min-w-0 px-3 sm:px-3.5 py-2.5 rounded-xl bg-softbg border border-gray-200/80 flex flex-col sm:flex-row sm:items-center justify-center sm:justify-start gap-0.5 sm:gap-2.5">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500 truncate">
                        Mon–Sat Hours
                    </span>
                    <span class="text-xs sm:text-sm font-bold text-charcoal leading-tight whitespace-nowrap">
                        7:00 AM – 4:30 PM
                    </span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 sm:gap-2.5">
                <button
                    type="button"
                    @click="openDispatchModal(defaultDispatchDays)"
                    class="col-span-2 sm:col-span-1 justify-center px-4 sm:px-5 py-2.5 sm:py-3 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer inline-flex items-center gap-2 whitespace-nowrap"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Set Daily Roster</span>
                </button>

                <button
                    type="button"
                    @click="openCopyDayModal()"
                    class="justify-center px-3 sm:px-4 py-2.5 sm:py-3 bg-softbg hover:bg-gray-200 border border-gray-300 text-charcoal text-sm font-semibold rounded-xl transition cursor-pointer inline-flex items-center gap-1.5 sm:gap-2 whitespace-nowrap"
                >
                    <svg class="w-4 h-4 text-problue shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span>Copy Day</span>
                </button>

                <button
                    type="button"
                    @click="openClearModal(null, 'All Employees')"
                    class="justify-center px-3 sm:px-4 py-2.5 sm:py-3 bg-softbg hover:bg-alertred/10 border border-gray-300 hover:border-alertred/30 text-gray-700 hover:text-alertred text-sm font-semibold rounded-xl transition cursor-pointer inline-flex items-center gap-1.5 sm:gap-2 whitespace-nowrap"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Clear Week</span>
                </button>
            </div>
        </div>

        <!-- Row 2: Search Input + Mobile Day Switcher -->
        <div class="pt-3 border-t border-gray-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <form method="GET" action="{{ $schedulesIndexUrl }}" class="relative w-full lg:max-w-sm">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Filter employee or role..."
                    class="w-full pl-3.5 pr-12 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue transition"
                >
                <div class="absolute inset-y-0 right-3 flex items-center gap-1.5">
                    @if($search !== '')
                        <a
                            href="{{ $schedulesIndexUrl }}"
                            title="Clear search"
                            class="text-gray-400 hover:text-alertred text-sm font-bold px-1"
                        >
                            ✕
                        </a>
                    @endif
                    <button
                        type="submit"
                        aria-label="Search"
                        class="text-gray-500 hover:text-charcoal cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                    </button>
                </div>
            </form>

            <!-- Mobile Day Filter Grid (All Week + Mon–Sat visible with zero horizontal clipping) -->
            <div class="lg:hidden grid grid-cols-4 gap-1.5">
                <button
                    type="button"
                    @click="mobileDayFilter = 'all'"
                    :class="mobileDayFilter === 'all'
                        ? 'bg-forest text-white shadow-2xs'
                        : 'bg-softbg text-charcoal hover:bg-gray-200'"
                    class="col-span-2 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer text-center"
                >
                    All Week
                </button>

                @foreach($weekDaysMeta as $meta)
                    <button
                        type="button"
                        @click="mobileDayFilter = '{{ $meta['name'] }}'"
                        :class="mobileDayFilter === '{{ $meta['name'] }}'
                            ? 'bg-forest text-white shadow-2xs'
                            : 'bg-softbg text-charcoal hover:bg-gray-200'"
                        class="px-2 py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap transition cursor-pointer inline-flex items-center justify-center gap-1"
                    >
                        <span>{{ $meta['short'] }}</span>
                        @if($meta['is_today'])
                            <span
                                class="w-1.5 h-1.5 rounded-full shrink-0"
                                :class="mobileDayFilter === '{{ $meta['name'] }}' ? 'bg-white' : 'bg-forest'"
                            ></span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- INTERACTIVE WEEKLY DISPATCH GRID (MONDAY – SATURDAY ONLY)           -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">

        <!-- MOBILE VIEW: STACKED EMPLOYEE CARDS WITH COMPACT 3x2 GRID OR DAY FOCUS -->
        <div class="lg:hidden divide-y divide-gray-200">
            @forelse($employees as $emp)
                @php
                    $empSchedules = $emp->schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
                    $assignedCount = collect($daysOfWeek)->filter(fn ($d) => $empSchedules->has(strtolower($d)))->count();
                    $weekPayload = [];
                    foreach ($daysOfWeek as $d) {
                        $s = $empSchedules->get(strtolower($d));
                        $weekPayload[$d] = [
                            'active'     => (bool) $s,
                            'start_time' => $s ? \Carbon\Carbon::parse($s->start_time)->format('H:i') : '07:00',
                            'end_time'   => $s ? \Carbon\Carbon::parse($s->end_time)->format('H:i') : '16:30',
                        ];
                    }
                @endphp
                <div class="p-4 space-y-3">
                    <!-- Employee Header -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-base text-charcoal leading-snug break-words">{{ $emp->full_name }}</p>
                            <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                <span class="text-sm text-gray-500">{{ $emp->position }}</span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold shrink-0 {{ $assignedCount > 0 ? 'bg-forest/10 text-forest' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $assignedCount }}/6d
                                </span>
                            </div>
                        </div>

                        <!-- Horizontal 3-Dots Dropdown -->
                        <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0 -mr-1.5">
                            <button
                                type="button"
                                @click="open = !open"
                                aria-label="Employee schedule actions"
                                class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-gray-500 hover:text-charcoal hover:bg-gray-100 transition cursor-pointer"
                            >
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                class="absolute right-0 z-40 w-56 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                       {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5' : 'top-full mt-1.5' }}"
                            >
                                <button
                                    type="button"
                                    @click="open = false; openEmployeeWeekModal({
                                        employee_id: '{{ $emp->id }}',
                                        employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                        grace_period_minutes: {{ (int) ($emp->schedules->first()?->grace_period_minutes ?? 15) }},
                                        week: {{ \Illuminate\Support\Js::from($weekPayload) }}
                                    })"
                                    class="w-full px-4 py-2.5 text-sm font-semibold text-charcoal hover:bg-softbg flex items-center gap-2 cursor-pointer"
                                >
                                    <span>Edit Full Week (Mon–Sat)</span>
                                </button>
                                <button
                                    type="button"
                                    @click="open = false; openCopyEmployeeModal('{{ $emp->id }}')"
                                    class="w-full px-4 py-2.5 text-sm font-semibold text-problue hover:bg-softbg flex items-center gap-2 cursor-pointer"
                                >
                                    <span>Copy Week to Coworkers</span>
                                </button>
                                <div class="my-1 border-t border-gray-100"></div>
                                <button
                                    type="button"
                                    @click="open = false; openClearModal('{{ $emp->id }}', {{ \Illuminate\Support\Js::from($emp->full_name) }})"
                                    class="w-full px-4 py-2.5 text-sm font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2 cursor-pointer"
                                >
                                    <span>Clear Employee Shifts</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- MODE A: ALL WEEK COMPACT 3x2 MON–SAT GRID -->
                    <div x-show="mobileDayFilter === 'all'" class="grid grid-cols-3 gap-1.5 sm:gap-2">
                        @foreach($weekDaysMeta as $meta)
                            @php
                                $day  = $meta['name'];
                                $slot = $empSchedules->get(strtolower($day));
                            @endphp
                            <button
                                type="button"
                                @click="openCellModal({
                                    employee_id: '{{ $emp->id }}',
                                    employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                    day_of_week: '{{ $day }}',
                                    date_label: '{{ $meta['date_label'] }}',
                                    is_rest: {{ $slot ? 'false' : 'true' }},
                                    start_time: '{{ $slot ? \Carbon\Carbon::parse($slot->start_time)->format('H:i') : '07:00' }}',
                                    end_time: '{{ $slot ? \Carbon\Carbon::parse($slot->end_time)->format('H:i') : '16:30' }}',
                                    grace_period_minutes: {{ (int) ($slot?->grace_period_minutes ?? 15) }}
                                })"
                                class="p-2 sm:p-2.5 rounded-xl border text-left transition cursor-pointer min-w-0
                                {{ $meta['is_today'] ? 'ring-2 ring-forest/35 ' : '' }}
                                {{ $slot ? 'bg-forest/5 border-forest/25 active:bg-forest/15' : 'bg-softbg/70 border-gray-200 active:bg-gray-200' }}"
                            >
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-[11px] font-extrabold uppercase whitespace-nowrap {{ $meta['is_today'] ? 'text-forest' : 'text-gray-600' }}">
                                        {{ $meta['short'] }}
                                    </span>
                                    <span class="text-[11px] text-gray-400 font-mono whitespace-nowrap">{{ $meta['date_label'] }}</span>
                                </div>

                                @if($slot)
                                    <p class="font-mono text-xs sm:text-sm font-extrabold text-charcoal mt-1.5 leading-tight whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }}
                                    </p>
                                    <p class="font-mono text-[11px] sm:text-xs text-gray-600 leading-tight mt-0.5 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}
                                    </p>
                                @else
                                    <p class="text-xs font-medium text-gray-400 mt-2">Rest</p>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    <!-- MODE B: SINGLE SELECTED DAY FULL-WIDTH ACTION BAR -->
                    @foreach($weekDaysMeta as $meta)
                        @php
                            $day  = $meta['name'];
                            $slot = $empSchedules->get(strtolower($day));
                        @endphp
                        <button
                            type="button"
                            x-show="mobileDayFilter === '{{ $day }}'"
                            x-cloak
                            @click="openCellModal({
                                employee_id: '{{ $emp->id }}',
                                employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                day_of_week: '{{ $day }}',
                                date_label: '{{ $meta['date_label'] }}',
                                is_rest: {{ $slot ? 'false' : 'true' }},
                                start_time: '{{ $slot ? \Carbon\Carbon::parse($slot->start_time)->format('H:i') : '07:00' }}',
                                end_time: '{{ $slot ? \Carbon\Carbon::parse($slot->end_time)->format('H:i') : '16:30' }}',
                                grace_period_minutes: {{ (int) ($slot?->grace_period_minutes ?? 15) }}
                            })"
                            class="w-full px-3.5 py-3 rounded-xl border flex items-center justify-between gap-3 transition cursor-pointer text-left
                            {{ $slot ? 'bg-forest/10 border-forest/30 text-charcoal' : 'bg-softbg border-dashed border-gray-300 text-gray-500' }}"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold uppercase tracking-wider whitespace-nowrap {{ $meta['is_today'] ? 'text-forest' : 'text-gray-500' }}">
                                    {{ $meta['short'] }} &bull; {{ $meta['date_label'] }}
                                </p>
                                @if($slot)
                                    <p class="font-mono text-sm font-extrabold text-forest mt-0.5 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}
                                    </p>
                                @else
                                    <p class="text-sm font-medium text-gray-400 mt-0.5">Rest Day</p>
                                @endif
                            </div>
                            <span class="px-3 py-1.5 rounded-lg bg-white border text-xs font-bold shrink-0 whitespace-nowrap {{ $slot ? 'border-forest/20 text-forest' : 'border-gray-200 text-problue' }}">
                                {{ $slot ? 'Edit' : '+ Assign' }}
                            </span>
                        </button>
                    @endforeach
                </div>
            @empty
                <div class="px-5 py-12 text-center text-base text-gray-500">
                    No active employees found.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: 6-DAY WEEKLY SCHEDULE TABLE (MON–SAT, FITS 100% WIDTH) -->
        <div class="hidden lg:block overflow-visible">
            <table class="w-full table-fixed text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-600 font-bold">
                        <th class="w-[22%] px-3.5 xl:px-5 py-4 rounded-tl-2xl">Employee</th>
                        @foreach($weekDaysMeta as $meta)
                            <th class="w-[11.7%] px-1.5 xl:px-2.5 py-4 text-center {{ $meta['is_today'] ? 'bg-forest/10 text-forest' : '' }}">
                                <div class="flex flex-col items-center gap-0.5">
                                    <span class="text-sm font-extrabold">{{ $meta['short'] }}</span>
                                    <span class="text-xs font-mono font-normal {{ $meta['is_today'] ? 'text-forest font-bold' : 'text-gray-500' }}">
                                        {{ $meta['date_label'] }}
                                    </span>
                                </div>
                            </th>
                        @endforeach
                        <th class="w-[7.8%] px-2 xl:px-4 py-4 text-center rounded-tr-2xl">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($employees as $emp)
                        @php
                            $empSchedules = $emp->schedules->keyBy(fn ($s) => strtolower($s->day_of_week));
                            $weekPayload = [];
                            foreach ($daysOfWeek as $d) {
                                $s = $empSchedules->get(strtolower($d));
                                $weekPayload[$d] = [
                                    'active'     => (bool) $s,
                                    'start_time' => $s ? \Carbon\Carbon::parse($s->start_time)->format('H:i') : '07:00',
                                    'end_time'   => $s ? \Carbon\Carbon::parse($s->end_time)->format('H:i') : '16:30',
                                ];
                            }
                        @endphp
                        <tr class="hover:bg-softbg/50 transition">
                            <!-- Employee Name & Position -->
                            <td class="px-3.5 xl:px-5 py-3.5">
                                <p class="text-base font-bold text-charcoal leading-snug truncate" title="{{ $emp->full_name }}">
                                    {{ $emp->full_name }}
                                </p>
                                <p class="text-sm text-gray-500 mt-0.5 truncate" title="{{ $emp->position }}">
                                    {{ $emp->position }}
                                </p>
                            </td>

                            <!-- Monday to Saturday Cells -->
                            @foreach($weekDaysMeta as $meta)
                                @php
                                    $day  = $meta['name'];
                                    $slot = $empSchedules->get(strtolower($day));
                                @endphp
                                <td class="px-1.5 xl:px-2.5 py-3 text-center {{ $meta['is_today'] ? 'bg-forest/[0.03]' : '' }}">
                                    <button
                                        type="button"
                                        @click="openCellModal({
                                            employee_id: '{{ $emp->id }}',
                                            employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                            day_of_week: '{{ $day }}',
                                            date_label: '{{ $meta['date_label'] }}',
                                            is_rest: {{ $slot ? 'false' : 'true' }},
                                            start_time: '{{ $slot ? \Carbon\Carbon::parse($slot->start_time)->format('H:i') : '07:00' }}',
                                            end_time: '{{ $slot ? \Carbon\Carbon::parse($slot->end_time)->format('H:i') : '16:30' }}',
                                            grace_period_minutes: {{ (int) ($slot?->grace_period_minutes ?? 15) }}
                                        })"
                                        class="group w-full min-h-[60px] px-1.5 xl:px-2.5 py-2.5 rounded-xl border flex flex-col items-center justify-center text-center transition cursor-pointer
                                        {{ $slot
                                            ? 'bg-forest/10 border-forest/25 hover:bg-forest/20 text-charcoal'
                                            : 'bg-gray-50/70 border-gray-200/80 hover:border-problue/40 hover:bg-problue/5 text-gray-400 hover:text-problue' }}"
                                    >
                                        @if($slot)
                                            <span class="block font-mono text-sm font-extrabold text-forest leading-tight whitespace-nowrap">
                                                {{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }}
                                            </span>
                                            <span class="block font-mono text-sm font-semibold text-gray-600 leading-tight mt-0.5 whitespace-nowrap">
                                                {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}
                                            </span>
                                        @else
                                            <span class="block text-sm font-semibold group-hover:hidden">&mdash;</span>
                                            <span class="hidden group-hover:block text-xs xl:text-sm font-bold">+ Assign</span>
                                        @endif
                                    </button>
                                </td>
                            @endforeach

                            <!-- Centered Row Actions 3-Dots -->
                            <td class="px-2 xl:px-4 py-3.5 text-center">
                                <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-flex justify-center">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        aria-label="Row schedule actions"
                                        class="w-9 h-9 inline-flex items-center justify-center rounded-xl text-gray-500 hover:text-charcoal hover:bg-gray-100 transition cursor-pointer"
                                    >
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        </svg>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        @click.outside="open = false"
                                        class="absolute right-0 z-40 w-56 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                               {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5' : 'top-full mt-1.5' }}"
                                    >
                                        <button
                                            type="button"
                                            @click="open = false; openEmployeeWeekModal({
                                                employee_id: '{{ $emp->id }}',
                                                employee_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                grace_period_minutes: {{ (int) ($emp->schedules->first()?->grace_period_minutes ?? 15) }},
                                                week: {{ \Illuminate\Support\Js::from($weekPayload) }}
                                            })"
                                            class="w-full px-4 py-2.5 text-sm font-semibold text-charcoal hover:bg-softbg flex items-center gap-2 cursor-pointer"
                                        >
                                            <span>Edit Full Week (Mon–Sat)</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="open = false; openCopyEmployeeModal('{{ $emp->id }}')"
                                            class="w-full px-4 py-2.5 text-sm font-semibold text-problue hover:bg-softbg flex items-center gap-2 cursor-pointer"
                                        >
                                            <span>Copy Week to Coworkers</span>
                                        </button>
                                        <div class="my-1 border-t border-gray-100"></div>
                                        <button
                                            type="button"
                                            @click="open = false; openClearModal('{{ $emp->id }}', {{ \Illuminate\Support\Js::from($emp->full_name) }})"
                                            class="w-full px-4 py-2.5 text-sm font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2 cursor-pointer"
                                        >
                                            <span>Clear Employee Shifts</span>
                                        </button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-12 text-center text-base text-gray-500">
                                No active employees found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: SINGLE CELL QUICK EDIT                                     -->
    <!-- =================================================================== -->
    <div
        x-show="cellModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4"
        @keydown.escape.window="cellModalOpen = false"
    >
        <div @click.outside="cellModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3.5">
                <div>
                    <h3 class="text-lg font-bold text-charcoal" x-text="cellForm.employee_name"></h3>
                    <p class="text-sm text-forest font-semibold" x-text="cellForm.day_of_week + ' (' + cellForm.date_label + ')'"></p>
                </div>
                <button type="button" @click="cellModalOpen = false" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-charcoal text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ $schedulesStoreUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="single_cell">
                <input type="hidden" name="employee_id" :value="cellForm.employee_id">
                <input type="hidden" name="day_of_week" :value="cellForm.day_of_week">

                <!-- Rest Day Toggle -->
                <label class="flex items-center justify-between p-3.5 rounded-xl bg-softbg border border-gray-200 cursor-pointer">
                    <span class="text-sm font-bold text-charcoal">Set as Rest Day (No Shift)</span>
                    <input type="checkbox" name="is_rest" value="1" x-model="cellForm.is_rest" class="w-4 h-4 rounded text-forest focus:ring-forest">
                </label>

                <div x-show="!cellForm.is_rest" class="space-y-4">
                    <!-- Quick Shift Presets -->
                    <div>
                        <span class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Quick Shift Presets</span>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="cellForm.start_time = '07:00'; cellForm.end_time = '16:30'" class="px-2.5 py-2.5 rounded-xl bg-forest/10 hover:bg-forest/20 text-forest text-xs font-bold cursor-pointer">
                                7:00 – 4:30
                            </button>
                            <button type="button" @click="cellForm.start_time = '07:00'; cellForm.end_time = '12:00'" class="px-2.5 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-xs font-semibold cursor-pointer">
                                7:00 – 12:00
                            </button>
                            <button type="button" @click="cellForm.start_time = '13:00'; cellForm.end_time = '16:30'" class="px-2.5 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-xs font-semibold cursor-pointer">
                                1:00 – 4:30
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-bold text-charcoal mb-1.5">Start Time</label>
                            <input type="time" name="start_time" x-model="cellForm.start_time" :required="!cellForm.is_rest" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm font-mono">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-charcoal mb-1.5">End Time</label>
                            <input type="time" name="end_time" x-model="cellForm.end_time" :required="!cellForm.is_rest" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm font-mono">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Grace Period (Minutes)</label>
                        <input type="number" name="grace_period_minutes" x-model="cellForm.grace_period_minutes" min="0" max="120" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" @click="cellModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-forest hover:bg-forest-dark text-white text-sm font-bold shadow-sm cursor-pointer">
                        Save Shift
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 2: PER-EMPLOYEE FULL WEEK EDITOR (MONDAY – SATURDAY)          -->
    <!-- =================================================================== -->
    <div
        x-show="empWeekModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4 overflow-y-auto"
        @keydown.escape.window="empWeekModalOpen = false"
    >
        <div @click.outside="empWeekModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-xl my-auto p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3.5">
                <div>
                    <h3 class="text-lg font-bold text-charcoal">Edit Weekly Schedule (Mon–Sat)</h3>
                    <p class="text-sm text-forest font-semibold" x-text="empWeekForm.employee_name"></p>
                </div>
                <button type="button" @click="empWeekModalOpen = false" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-charcoal text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ $schedulesStoreUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="employee_week">
                <input type="hidden" name="employee_id" :value="empWeekForm.employee_id">

                <div class="flex flex-wrap items-center justify-between gap-2.5 bg-softbg p-3.5 rounded-xl border border-gray-200">
                    <div class="flex items-center gap-2.5">
                        <label class="text-sm font-bold text-charcoal">Grace (mins):</label>
                        <input type="number" name="grace_period_minutes" x-model="empWeekForm.grace_period_minutes" min="0" max="120" class="w-20 px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-sm font-bold">
                    </div>
                    <button type="button" @click="applyStandardMonSat()" class="px-3.5 py-2 rounded-xl bg-forest/15 hover:bg-forest/25 text-forest text-xs font-bold cursor-pointer">
                        Fill All Mon–Sat (7:00 – 4:30)
                    </button>
                </div>

                <div class="space-y-2.5 max-h-[55vh] overflow-y-auto pr-1">
                    @foreach($daysOfWeek as $day)
                        <div class="p-3.5 rounded-xl border border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5"
                             :class="empWeekForm.week['{{ $day }}']?.active ? 'bg-white' : 'bg-gray-50'">
                            <div class="flex items-center justify-between">
                                <label class="inline-flex items-center gap-2.5 cursor-pointer min-w-[130px]">
                                    <input type="checkbox" name="week[{{ $day }}][active]" value="1" x-model="empWeekForm.week['{{ $day }}'].active" class="w-4 h-4 rounded text-forest focus:ring-forest">
                                    <span class="text-sm font-bold text-charcoal">{{ $day }}</span>
                                </label>
                                <span x-show="!empWeekForm.week['{{ $day }}']?.active" class="sm:hidden text-sm font-medium text-gray-400">
                                    Rest Day
                                </span>
                            </div>

                            <div class="flex items-center gap-2" x-show="empWeekForm.week['{{ $day }}']?.active">
                                <input type="time" name="week[{{ $day }}][start_time]" x-model="empWeekForm.week['{{ $day }}'].start_time" class="flex-1 sm:flex-initial px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm font-mono">
                                <span class="text-sm text-gray-500">to</span>
                                <input type="time" name="week[{{ $day }}][end_time]" x-model="empWeekForm.week['{{ $day }}'].end_time" class="flex-1 sm:flex-initial px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-sm font-mono">
                            </div>

                            <span x-show="!empWeekForm.week['{{ $day }}']?.active" class="hidden sm:inline text-sm font-medium text-gray-400">
                                Rest Day
                            </span>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" @click="empWeekModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-forest hover:bg-forest-dark text-white text-sm font-bold shadow-sm cursor-pointer">
                        Save Mon–Sat Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 3: SET DAILY ROSTER / BULK DISPATCH (WITH STAFF SEARCH)       -->
    <!-- =================================================================== -->
    <div
        x-show="dispatchModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4 overflow-y-auto"
        @keydown.escape.window="dispatchModalOpen = false"
    >
        <div @click.outside="dispatchModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-xl my-auto p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3.5">
                <div>
                    <h3 class="text-lg font-bold text-charcoal">Set Daily Roster (Mon–Sat)</h3>
                    <p class="text-sm text-gray-500">Assign shift hours to selected staff for chosen operating days.</p>
                </div>
                <button type="button" @click="dispatchModalOpen = false" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-charcoal text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ $schedulesStoreUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="daily_dispatch">

                <!-- Operating Days Selection (Mon–Sat) -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="text-sm font-bold text-charcoal">1. Select Operating Day(s) *</label>
                        <div class="flex items-center gap-1.5 text-xs">
                            @if($todayIsOperating)
                                <button type="button" @click="dispatchForm.days = ['{{ $todayName }}']" class="px-2.5 py-1 rounded-lg bg-softbg hover:bg-gray-200 font-semibold text-charcoal cursor-pointer">Today</button>
                            @endif
                            @if($tomorrowIsOperating)
                                <button type="button" @click="dispatchForm.days = ['{{ $tomorrowName }}']" class="px-2.5 py-1 rounded-lg bg-softbg hover:bg-gray-200 font-semibold text-charcoal cursor-pointer">Tomorrow</button>
                            @endif
                            <button type="button" @click="dispatchForm.days = [...daysOfWeek]" class="px-2.5 py-1 rounded-lg bg-forest/10 hover:bg-forest/20 font-bold text-forest cursor-pointer">All Mon–Sat</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
                        @foreach($daysOfWeek as $day)
                            <label class="cursor-pointer">
                                <input type="checkbox" name="days[]" value="{{ $day }}" x-model="dispatchForm.days" class="peer sr-only">
                                <div class="py-2.5 px-2 rounded-xl border border-gray-200 bg-softbg text-center text-sm font-bold text-charcoal peer-checked:bg-forest peer-checked:text-white peer-checked:border-forest transition">
                                    {{ substr($day, 0, 3) }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Shift Hours & Presets -->
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-sm font-bold text-charcoal">2. Shift Hours *</label>
                        <div class="flex items-center gap-1.5">
                            <button type="button" @click="dispatchForm.start_time='07:00'; dispatchForm.end_time='16:30'" class="px-2.5 py-1 rounded-lg bg-forest/10 text-forest text-xs font-bold cursor-pointer">7:00–4:30</button>
                            <button type="button" @click="dispatchForm.start_time='07:00'; dispatchForm.end_time='12:00'" class="px-2.5 py-1 rounded-lg bg-softbg text-charcoal text-xs font-semibold cursor-pointer">7:00–12:00</button>
                            <button type="button" @click="dispatchForm.start_time='13:00'; dispatchForm.end_time='16:30'" class="px-2.5 py-1 rounded-lg bg-softbg text-charcoal text-xs font-semibold cursor-pointer">1:00–4:30</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        <div>
                            <span class="block text-xs font-semibold text-gray-500 mb-1">Start</span>
                            <input type="time" name="start_time" x-model="dispatchForm.start_time" required class="w-full px-3 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm font-mono">
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-gray-500 mb-1">End</span>
                            <input type="time" name="end_time" x-model="dispatchForm.end_time" required class="w-full px-3 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm font-mono">
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-gray-500 mb-1">Grace (m)</span>
                            <input type="number" name="grace_period_minutes" x-model="dispatchForm.grace_period_minutes" min="0" max="120" class="w-full px-3 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm">
                        </div>
                    </div>
                </div>

                <!-- Employee Selection with Live Search -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <label class="text-sm font-bold text-charcoal">
                            3. Select Staff (<span x-text="dispatchForm.employee_ids.length"></span> selected) *
                        </label>
                        <div class="flex items-center gap-2 text-xs">
                            <button
                                type="button"
                                @click="selectVisibleDispatchStaff()"
                                class="text-problue font-bold hover:underline cursor-pointer"
                                x-text="dispatchSearch.trim() !== '' ? 'Select Visible' : 'Select All'"
                            ></button>
                            <span class="text-gray-300">|</span>
                            <button type="button" @click="dispatchForm.employee_ids = []" class="text-gray-500 font-semibold hover:underline cursor-pointer">Clear</button>
                        </div>
                    </div>

                    <!-- Search Bar inside Set Daily Roster -->
                    <div class="relative mb-2.5">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z"/>
                        </svg>
                        <input
                            type="text"
                            x-model="dispatchSearch"
                            placeholder="Search staff by name or position..."
                            class="w-full pl-10 pr-8 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest"
                        >
                        <button
                            type="button"
                            x-show="dispatchSearch.trim() !== ''"
                            x-cloak
                            @click="dispatchSearch = ''"
                            aria-label="Clear staff search"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-charcoal text-sm font-bold cursor-pointer"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-xl divide-y divide-gray-100">
                        @foreach($allEmployees as $emp)
                            <label
                                x-show="matchesDispatchSearch('{{ $emp->id }}')"
                                class="flex items-center justify-between px-4 py-3 hover:bg-softbg cursor-pointer"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <input type="checkbox" name="employee_ids[]" value="{{ $emp->id }}" x-model="dispatchForm.employee_ids" class="w-4 h-4 rounded text-forest focus:ring-forest">
                                    <span class="text-sm font-semibold text-charcoal truncate">{{ $emp->full_name }}</span>
                                </div>
                                <span class="text-xs text-gray-500 shrink-0 ml-2">{{ $emp->position }}</span>
                            </label>
                        @endforeach

                        <div
                            x-show="visibleDispatchStaffCount() === 0"
                            x-cloak
                            class="px-4 py-6 text-center text-sm text-gray-500"
                        >
                            No staff matching "<span class="font-semibold text-charcoal" x-text="dispatchSearch"></span>" found.
                        </div>
                    </div>

                    <label class="mt-3 flex items-center gap-2.5 text-sm text-gray-600 cursor-pointer">
                        <input type="checkbox" name="replace_unselected" value="1" class="w-4 h-4 rounded text-forest focus:ring-forest">
                        <span>Set unchecked employees to <strong>Rest Day</strong> on the selected day(s)</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" @click="dispatchModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-forest hover:bg-forest-dark text-white text-sm font-bold shadow-sm cursor-pointer">
                        Apply Roster
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 4: COPY DAY ROSTER (MON–SAT ONLY)                             -->
    <!-- =================================================================== -->
    <div
        x-show="copyDayModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4"
        @keydown.escape.window="copyDayModalOpen = false"
    >
        <div @click.outside="copyDayModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3.5">
                <h3 class="text-lg font-bold text-charcoal">Copy Day Roster (Mon–Sat)</h3>
                <button type="button" @click="copyDayModalOpen = false" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-charcoal text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ $schedulesCopyUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="copy_mode" value="day">

                <div>
                    <label class="block text-sm font-bold text-charcoal mb-1.5">Copy From Day *</label>
                    <select name="source_day" x-model="copyDayForm.source_day" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                        @foreach($daysOfWeek as $day)
                            <option value="{{ $day }}">{{ $day }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-charcoal mb-2">Copy Onto Target Day(s) *</label>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach($daysOfWeek as $day)
                            <label class="cursor-pointer" :class="copyDayForm.source_day === '{{ $day }}' ? 'opacity-40 pointer-events-none' : ''">
                                <input type="checkbox" name="target_days[]" value="{{ $day }}" :disabled="copyDayForm.source_day === '{{ $day }}'" class="peer sr-only">
                                <div class="py-2.5 px-2 rounded-xl border border-gray-200 bg-softbg text-center text-sm font-bold text-charcoal peer-checked:bg-problue peer-checked:text-white peer-checked:border-problue transition">
                                    {{ $day }}
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" @click="copyDayModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-problue hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                        Copy Roster
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 5: COPY EMPLOYEE SCHEDULE TO COWORKERS                        -->
    <!-- =================================================================== -->
    <div
        x-show="copyEmpModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4"
        @keydown.escape.window="copyEmpModalOpen = false"
    >
        <div @click.outside="copyEmpModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3.5">
                <h3 class="text-lg font-bold text-charcoal">Copy Schedule to Coworkers</h3>
                <button type="button" @click="copyEmpModalOpen = false" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-charcoal text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ $schedulesCopyUrl }}" class="space-y-4">
                @csrf
                <input type="hidden" name="copy_mode" value="employee">

                <div>
                    <label class="block text-sm font-bold text-charcoal mb-1.5">Copy From Employee *</label>
                    <select name="source_employee_id" x-model="copyEmpForm.source_employee_id" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal">
                        @foreach($allEmployees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->full_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-charcoal mb-2">Apply to Coworker(s) *</label>
                    <div class="max-h-48 overflow-y-auto border border-gray-200 rounded-xl divide-y divide-gray-100">
                        @foreach($allEmployees as $emp)
                            <label class="flex items-center gap-3 px-4 py-3 hover:bg-softbg cursor-pointer"
                                   x-show="copyEmpForm.source_employee_id !== '{{ $emp->id }}'">
                                <input type="checkbox" name="target_employee_ids[]" value="{{ $emp->id }}" class="w-4 h-4 rounded text-problue focus:ring-problue">
                                <span class="text-sm font-semibold text-charcoal">{{ $emp->full_name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" @click="copyEmpModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-problue hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                        Copy Schedule
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 6: CLEAR SHIFTS CONFIRMATION                                  -->
    <!-- =================================================================== -->
    <div
        x-show="clearModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4"
        @keydown.escape.window="clearModalOpen = false"
    >
        <div @click.outside="clearModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-sm p-5 sm:p-6 space-y-4">
            <h3 class="text-lg font-bold text-charcoal">Clear Scheduled Shifts?</h3>
            <p class="text-sm text-gray-600 leading-relaxed">
                Are you sure you want to remove all Mon–Sat shifts for <strong class="text-charcoal" x-text="clearForm.target_label"></strong>?
            </p>

            <form method="POST" action="{{ $schedulesCopyUrl }}" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                <input type="hidden" name="copy_mode" value="clear">
                <input type="hidden" name="employee_id" :value="clearForm.employee_id">

                <button type="button" @click="clearModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-alertred hover:bg-red-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Yes, Clear Shifts
                </button>
            </form>
        </div>
    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<script>
function dailyScheduleBoard(config) {
    const defaultDays = config.daysOfWeek || ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const buildDefaultWeek = () => Object.fromEntries(
        defaultDays.map((day) => [day, { active: false, start_time: '07:00', end_time: '16:30' }])
    );

    return {
        allIds: config.allIds || [],
        searchableStaff: config.searchableStaff || [],
        daysOfWeek: defaultDays,
        todayName: config.todayName || 'Monday',
        tomorrowName: config.tomorrowName || 'Tuesday',
        defaultDispatchDays: config.defaultDispatchDays || ['Monday'],
        mobileDayFilter: 'all',

        cellModalOpen: false,
        cellForm: {
            employee_id: '',
            employee_name: '',
            day_of_week: 'Monday',
            date_label: '',
            is_rest: false,
            start_time: '07:00',
            end_time: '16:30',
            grace_period_minutes: 15,
        },

        empWeekModalOpen: false,
        empWeekForm: {
            employee_id: '',
            employee_name: '',
            grace_period_minutes: 15,
            week: buildDefaultWeek(),
        },

        dispatchModalOpen: false,
        dispatchSearch: '',
        dispatchForm: {
            days: config.defaultDispatchDays || ['Monday'],
            start_time: '07:00',
            end_time: '16:30',
            grace_period_minutes: 15,
            employee_ids: [],
        },

        copyDayModalOpen: false,
        copyDayForm: {
            source_day: config.todayName || 'Monday',
        },

        copyEmpModalOpen: false,
        copyEmpForm: {
            source_employee_id: '',
        },

        clearModalOpen: false,
        clearForm: {
            employee_id: '',
            target_label: 'All Employees',
        },

        matchesDispatchSearch(empId) {
            const term = (this.dispatchSearch || '').trim().toLowerCase();
            if (!term) return true;
            const staff = this.searchableStaff.find((s) => s.id === String(empId));
            if (!staff) return true;
            return staff.name.includes(term) || staff.position.includes(term);
        },

        visibleDispatchStaffCount() {
            const term = (this.dispatchSearch || '').trim().toLowerCase();
            if (!term) return this.searchableStaff.length;
            return this.searchableStaff.filter((s) => s.name.includes(term) || s.position.includes(term)).length;
        },

        selectVisibleDispatchStaff() {
            const term = (this.dispatchSearch || '').trim().toLowerCase();
            if (!term) {
                this.dispatchForm.employee_ids = [...this.allIds];
                return;
            }
            const visibleIds = this.searchableStaff
                .filter((s) => s.name.includes(term) || s.position.includes(term))
                .map((s) => s.id);
            const merged = new Set([...this.dispatchForm.employee_ids.map(String), ...visibleIds]);
            this.dispatchForm.employee_ids = Array.from(merged);
        },

        openCellModal(payload) {
            this.cellForm = { ...payload };
            this.cellModalOpen = true;
        },

        openEmployeeWeekModal(payload) {
            const baseWeek = buildDefaultWeek();
            const incoming = payload.week || {};
            this.daysOfWeek.forEach((day) => {
                if (incoming[day]) {
                    baseWeek[day] = { ...baseWeek[day], ...incoming[day] };
                }
            });

            this.empWeekForm = {
                employee_id: payload.employee_id,
                employee_name: payload.employee_name,
                grace_period_minutes: payload.grace_period_minutes ?? 15,
                week: baseWeek,
            };
            this.empWeekModalOpen = true;
        },

        applyStandardMonSat() {
            this.daysOfWeek.forEach((day) => {
                this.empWeekForm.week[day] = {
                    active: true,
                    start_time: '07:00',
                    end_time: '16:30',
                };
            });
        },

        openDispatchModal(days) {
            this.dispatchSearch = '';
            this.dispatchForm.days = Array.isArray(days) && days.length ? [...days] : [...this.defaultDispatchDays];
            this.dispatchForm.employee_ids = [];
            this.dispatchModalOpen = true;
        },

        openCopyDayModal() {
            this.copyDayForm.source_day = this.todayName;
            this.copyDayModalOpen = true;
        },

        openCopyEmployeeModal(empId) {
            this.copyEmpForm.source_employee_id = String(empId);
            this.copyEmpModalOpen = true;
        },

        openClearModal(empId, label) {
            this.clearForm.employee_id = empId ? String(empId) : '';
            this.clearForm.target_label = label || 'All Employees';
            this.clearModalOpen = true;
        },
    };
}
</script>
@endsection
