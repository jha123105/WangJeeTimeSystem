@extends('layouts.employee')

@section('title', 'My Dashboard')
@section('page-title', 'My Dashboard')

@section('content')
@php
    $employee          = $employee ?? \App\Models\Employee::where('user_id', auth()->id())->first();
    $todaySchedule     = $todaySchedule ?? null;
    $todayAttendance   = $todayAttendance ?? null;
    $weeklyHours       = $weeklyHours ?? 0;
    $monthlyHours      = $monthlyHours ?? 0;
    $lateCount         = $lateCount ?? 0;
    $absentCount       = $absentCount ?? 0;
    $recentAttendances = $recentAttendances ?? collect();
    $schedules         = $schedules ?? collect();
    $daysOfWeek        = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    $scheduleMap       = $schedules->keyBy(fn ($s) => strtolower($s->day_of_week));

    $empName   = $employee->full_name ?? auth()->user()->name;
    $nameParts = preg_split('/\s+/', trim((string) $empName)) ?: [];
    $initials  = strtoupper(
        mb_substr($nameParts[0] ?? 'E', 0, 1) .
        (count($nameParts) > 1 ? mb_substr(end($nameParts), 0, 1) : '')
    );
@endphp

<div x-data="{ showPin: false, qrZoomOpen: false }" class="space-y-6">

    <!-- Flash Banners -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-success text-white shadow-sm flex items-center gap-3">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-semibold text-sm sm:text-base">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm flex items-center gap-3">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
            </svg>
            <span class="font-semibold text-sm sm:text-base">{{ session('error') }}</span>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- TOP SECTION: PROFILE STATUS + DIGITAL QR PASS                       -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">

        <!-- Left (7 cols): Employee Profile & Today's Shift/Log -->
        <div class="xl:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between gap-5">
            <div class="flex items-center gap-4">
                <div class="relative w-16 h-16 sm:w-18 sm:h-18 rounded-2xl bg-forest text-white flex items-center justify-center font-extrabold text-xl shrink-0 overflow-hidden border border-gray-200 shadow-xs">
                    <span>{{ $initials }}</span>
                    @if(!empty($employee?->photo_path))
                        <img
                            src="{{ asset('storage/' . ltrim($employee->photo_path, '/')) }}"
                            alt="{{ $empName }}"
                            onerror="this.remove()"
                            class="absolute inset-0 w-full h-full object-cover"
                        >
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg sm:text-xl font-extrabold text-charcoal truncate">
                            {{ $empName }}
                        </h2>
                        @if(!empty($employee?->qr_code))
                            <span class="font-mono text-[11px] font-bold px-2.5 py-0.5 rounded-md bg-softbg border border-gray-200 text-charcoal">
                                {{ $employee->qr_code }}
                            </span>
                        @endif
                    </div>

                    <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                        {{ $employee->position ?? 'Staff Member' }}
                    </p>

                    @if(!empty($employee?->pin_code))
                        <div class="mt-2 inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-forest/10 border border-forest/20">
                            <span class="text-[11px] font-semibold text-charcoal">Terminal PIN:</span>
                            <span class="font-mono text-xs font-extrabold text-forest tracking-wider" x-text="showPin ? '{{ $employee->pin_code }}' : '••••'"></span>
                            <button
                                type="button"
                                @click="showPin = !showPin"
                                class="text-[11px] font-bold text-problue hover:underline cursor-pointer ml-1"
                                x-text="showPin ? 'Hide' : 'Show'"
                            ></button>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Today's Shift & Today's Log -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-gray-100">
                <div class="bg-softbg border border-gray-200 rounded-xl px-4 py-3">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Today's Shift ({{ now()->format('D') }})</span>
                    @if($todaySchedule)
                        <span class="block text-sm font-bold text-charcoal mt-0.5 font-mono">
                            {{ \Carbon\Carbon::parse($todaySchedule->start_time)->format('h:i A') }} – {{ \Carbon\Carbon::parse($todaySchedule->end_time)->format('h:i A') }}
                        </span>
                    @else
                        <span class="block text-sm font-bold text-gray-500 mt-0.5">Flexible / No Fixed Shift</span>
                    @endif
                </div>

                <div class="bg-softbg border border-gray-200 rounded-xl px-4 py-3">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Today's Attendance</span>
                    @if(!$todayAttendance || !$todayAttendance->time_in)
                        <span class="block text-sm font-bold text-gray-500 mt-0.5">Not Timed In Yet</span>
                    @elseif(is_null($todayAttendance->time_out))
                        <span class="block text-sm font-bold text-forest mt-0.5">
                            Timed In at {{ \Carbon\Carbon::parse($todayAttendance->time_in)->format('h:i A') }}
                        </span>
                    @else
                        <span class="block text-sm font-bold text-problue mt-0.5">
                            {{ \Carbon\Carbon::parse($todayAttendance->time_in)->format('h:i A') }} – {{ \Carbon\Carbon::parse($todayAttendance->time_out)->format('h:i A') }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right (5 cols): My Digital QR Pass -->
        <div class="xl:col-span-5 bg-gradient-to-br from-forest-dark via-forest to-emerald-700 text-white rounded-2xl shadow-sm p-5 sm:p-6 flex items-center justify-between gap-4 relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-36 h-36 rounded-full bg-white/5 pointer-events-none"></div>

            <div class="min-w-0 flex-1 space-y-2 relative z-10">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/15 text-[10px] font-bold uppercase tracking-wider text-emerald-100">
                    Digital ID Pass
                </span>
                <h3 class="text-base sm:text-lg font-extrabold leading-snug">
                    My Attendance QR Code
                </h3>
                <p class="text-xs text-emerald-100/90 leading-relaxed">
                    Present this QR code to the scanner upon arrival and departure.
                </p>

                @if(!empty($employee?->qr_code))
                    <div class="pt-1 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="qrZoomOpen = true"
                            class="px-3.5 py-1.5 rounded-xl bg-white text-forest hover:bg-emerald-50 text-xs font-extrabold shadow-xs transition cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16zm0-11v6m-3-3h6"/>
                            </svg>
                            <span>Enlarge QR</span>
                        </button>
                    </div>
                @endif
            </div>

            <!-- Scannable QR Code Frame -->
            @if(!empty($employee?->qr_code))
                <button
                    type="button"
                    @click="qrZoomOpen = true"
                    title="Click to enlarge QR code"
                    class="bg-white p-2.5 rounded-2xl shadow-md shrink-0 text-center group cursor-pointer hover:scale-105 transition-transform relative z-10"
                >
                    <div class="w-24 h-24 sm:w-28 sm:h-28 flex items-center justify-center">
                        @if(class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(104)->margin(0)->generate($employee->qr_code) !!}
                        @else
                            <span class="font-mono text-xs font-bold text-charcoal">{{ $employee->qr_code }}</span>
                        @endif
                    </div>
                    <span class="block font-mono text-[10px] font-extrabold text-charcoal mt-1.5 tracking-tight">
                        {{ $employee->qr_code }}
                    </span>
                </button>
            @endif
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 4 KPI SUMMARY CARDS (HOURS, LATE & ABSENT COUNTERS)                 -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

        <!-- Weekly Hours -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">This Week</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-forest mt-1">
                {{ number_format((float) $weeklyHours, 1) }} <span class="text-xs font-bold text-gray-400">hrs</span>
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Total logged hours</p>
        </div>

        <!-- Monthly Hours -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">This Month</span>
            <p class="text-2xl sm:text-3xl font-extrabold text-problue mt-1">
                {{ number_format((float) $monthlyHours, 1) }} <span class="text-xs font-bold text-gray-400">hrs</span>
            </p>
            <p class="text-[11px] text-gray-500 mt-1">{{ now()->format('F Y') }}</p>
        </div>

        <!-- Late Counter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Late Arrivals</span>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $lateCount > 0 ? 'text-amber-600' : 'text-charcoal' }} mt-1">
                {{ $lateCount }}
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Recorded this month</p>
        </div>

        <!-- Absent Counter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5">
            <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Absences</span>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $absentCount > 0 ? 'text-alertred' : 'text-charcoal' }} mt-1">
                {{ $absentCount }}
            </p>
            <p class="text-[11px] text-gray-500 mt-1">Recorded this month</p>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- WEEKLY SCHEDULE STRIP (READ-ONLY)                                   -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-charcoal">My Assigned Weekly Schedule</h3>
                <p class="text-xs text-gray-500">Current shift assignments managed by your supervisor.</p>
            </div>
            @if(Route::has('employee.schedule'))
                <a href="{{ route('employee.schedule') }}" class="text-xs font-semibold text-problue hover:underline">
                    Full Schedule &rarr;
                </a>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5">
            @foreach($daysOfWeek as $day)
                @php
                    $slot    = $scheduleMap->get(strtolower($day));
                    $isToday = strtolower(now()->format('l')) === strtolower($day);
                @endphp
                <div class="p-3 rounded-xl border {{ $isToday ? 'border-forest bg-forest/5 ring-1 ring-forest/20' : ($slot ? 'border-gray-200 bg-softbg' : 'border-gray-100 bg-gray-50/60') }}">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-extrabold uppercase {{ $isToday ? 'text-forest' : 'text-gray-500' }}">
                            {{ substr($day, 0, 3) }}
                        </span>
                        @if($isToday)
                            <span class="px-1.5 py-0.5 rounded bg-forest text-white text-[9px] font-bold uppercase">Today</span>
                        @endif
                    </div>

                    @if($slot)
                        <p class="font-mono text-xs font-bold text-charcoal mt-1.5">
                            {{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }}
                        </p>
                        <p class="font-mono text-[11px] text-gray-500">
                            to {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}
                        </p>
                    @else
                        <p class="text-xs font-medium text-gray-400 mt-2">Rest Day</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- RECENT ATTENDANCE HISTORY (READ-ONLY)                               -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-charcoal">Recent Attendance Logs</h3>
                <p class="text-xs text-gray-500">Your latest time-in and time-out records.</p>
            </div>
            @if(Route::has('employee.attendance'))
                <a href="{{ route('employee.attendance') }}" class="text-xs font-semibold text-problue hover:underline">
                    View All History &rarr;
                </a>
            @endif
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($recentAttendances as $log)
                @php
                    $logDate = $log->date ?? $log->time_in;
                    $status  = strtolower((string) ($log->status ?? 'on_time'));
                    $hours   = $log->total_hours ?? ($log->time_in && $log->time_out
                        ? round(\Carbon\Carbon::parse($log->time_in)->diffInMinutes(\Carbon\Carbon::parse($log->time_out)) / 60, 2)
                        : null);
                @endphp
                <div class="p-4 flex items-center justify-between gap-3">
                    <div class="space-y-1">
                        <p class="font-bold text-sm text-charcoal">
                            {{ $logDate ? \Carbon\Carbon::parse($logDate)->format('M d, Y (D)') : '—' }}
                        </p>
                        <p class="font-mono text-xs text-gray-600">
                            In: <span class="font-bold text-charcoal">{{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}</span>
                            <span class="mx-1.5 text-gray-300">|</span>
                            Out: <span class="font-bold text-charcoal">{{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i A') : 'Active' }}</span>
                        </p>
                    </div>

                    <div class="text-right shrink-0 space-y-1">
                        @if($status === 'late')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-[11px] font-bold">Late</span>
                        @elseif($status === 'absent')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred text-[11px] font-bold">Absent</span>
                        @elseif($status === 'undertime')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-problue/15 text-problue text-[11px] font-bold">Undertime</span>
                        @elseif($status === 'unscheduled')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-forest text-[11px] font-bold">Present</span>
                        @else
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-success/15 text-forest text-[11px] font-bold">On Time</span>
                        @endif

                        <p class="font-mono text-[11px] text-gray-500">
                            {{ !is_null($hours) ? number_format((float) $hours, 2) . ' hrs' : '—' }}
                        </p>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No attendance logs recorded yet.
                </div>
            @endforelse
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Time In</th>
                        <th class="px-5 py-3.5">Time Out</th>
                        <th class="px-5 py-3.5">Hours Worked</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($recentAttendances as $log)
                        @php
                            $logDate = $log->date ?? $log->time_in;
                            $status  = strtolower((string) ($log->status ?? 'on_time'));
                            $hours   = $log->total_hours ?? ($log->time_in && $log->time_out
                                ? round(\Carbon\Carbon::parse($log->time_in)->diffInMinutes(\Carbon\Carbon::parse($log->time_out)) / 60, 2)
                                : null);
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5 font-bold whitespace-nowrap">
                                {{ $logDate ? \Carbon\Carbon::parse($logDate)->format('M d, Y (D)') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i A') : 'Still Timed In' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold">
                                {{ !is_null($hours) ? number_format((float) $hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                @if($status === 'late')
                                    <span class="px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold">Late</span>
                                @elseif($status === 'absent')
                                    <span class="px-2.5 py-1 rounded-full bg-alertred/15 text-alertred text-xs font-bold">Absent</span>
                                @elseif($status === 'undertime')
                                    <span class="px-2.5 py-1 rounded-full bg-problue/15 text-problue text-xs font-bold">Undertime</span>
                                @elseif($status === 'unscheduled')
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 text-forest text-xs font-bold">Present</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-success/15 text-forest text-xs font-bold">On Time</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                No attendance logs recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- ENLARGE QR PASS MODAL (FOR SCANNING AT TERMINAL)                    -->
    <!-- =================================================================== -->
    @if(!empty($employee?->qr_code))
        <div
            x-show="qrZoomOpen"
            x-cloak
            class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
            @keydown.escape.window="qrZoomOpen = false"
        >
            <div
                @click.outside="qrZoomOpen = false"
                class="bg-white rounded-3xl shadow-2xl border border-gray-200 w-full max-w-sm overflow-hidden text-center"
            >
                <div class="bg-forest text-white px-5 py-4 flex items-center justify-between">
                    <div class="text-left">
                        <p class="font-extrabold text-sm leading-none">WangjeeTime Digital Pass</p>
                        <p class="text-[10px] text-emerald-100 uppercase tracking-wider mt-1">Wangjee Agribiotech</p>
                    </div>
                    <button
                        type="button"
                        @click="qrZoomOpen = false"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white font-bold flex items-center justify-center cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div>
                        <p class="text-base font-extrabold text-charcoal">{{ $empName }}</p>
                        <p class="text-xs font-semibold text-problue">{{ $employee->position ?? 'Staff Member' }}</p>
                    </div>

                    <div class="inline-block p-4 rounded-2xl bg-white border-2 border-forest/25 shadow-xs">
                        @if(class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(210)->margin(1)->generate($employee->qr_code) !!}
                        @endif
                    </div>

                    <div>
                        <span class="inline-block font-mono text-sm font-extrabold px-3.5 py-1 rounded-lg bg-softbg border border-gray-200 text-charcoal">
                            {{ $employee->qr_code }}
                        </span>
                        <p class="text-[11px] text-gray-500 mt-2">
                            Hold your phone steady in front of the attendance camera.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection