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
    $scheduleMap       = $schedules->keyBy(fn ($s) => strtolower($s->day_of_week));

    $daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    if ($scheduleMap->has('sunday')) {
        $daysOfWeek[] = 'Sunday';
    }

    $empName   = $employee->full_name ?? auth()->user()->name;
    $nameParts = preg_split('/\s+/', trim((string) $empName)) ?: [];
    $initials  = strtoupper(
        mb_substr($nameParts[0] ?? 'E', 0, 1) .
        (count($nameParts) > 1 ? mb_substr(end($nameParts), 0, 1) : '')
    );

    $rawPhoto = $employee->photo ?? $employee->photo_path ?? $employee->profile_photo ?? $employee->avatar ?? null;
    $photoUrl = null;
    if ($rawPhoto) {
        if (\Illuminate\Support\Str::startsWith($rawPhoto, ['http://', 'https://', '/'])) {
            $photoUrl = $rawPhoto;
        } elseif (file_exists(public_path($rawPhoto))) {
            $photoUrl = asset($rawPhoto);
        } else {
            $photoUrl = asset('storage/' . ltrim($rawPhoto, '/'));
        }
    }
@endphp

<div x-data="{ qrZoomOpen: false }" class="w-full space-y-5 sm:space-y-6">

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

    <!-- =================================================================== -->
    <!-- TOP SECTION: PROFILE STATUS + DIGITAL QR PASS                       -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 sm:gap-6 items-stretch">

        <!-- Left (7 cols): Employee Profile & Today's Shift/Log -->
        <div class="xl:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between gap-5">

            <!-- Identity Header -->
            <div class="flex items-center gap-4">
                <div class="relative w-16 h-16 rounded-2xl bg-forest text-white flex items-center justify-center font-extrabold text-xl shrink-0 overflow-hidden border border-gray-200 shadow-2xs">
                    <span>{{ $initials }}</span>
                    @if($photoUrl)
                        <img
                            src="{{ $photoUrl }}"
                            alt="{{ $empName }}"
                            onerror="this.remove()"
                            class="absolute inset-0 w-full h-full object-cover"
                        >
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <h2 class="text-lg sm:text-xl font-bold text-charcoal truncate leading-tight">
                        {{ $empName }}
                    </h2>
                    <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-bold uppercase tracking-wide">
                        {{ $employee->position ?? 'Staff Member' }}
                    </span>
                </div>
            </div>

            <!-- Today's Shift & Today's Log -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-4 border-t border-gray-100">
                <div class="bg-softbg border border-gray-200/90 rounded-xl p-3.5 min-w-0">
                    <span class="block text-xs font-bold uppercase tracking-wider text-gray-500">
                        Today's Shift ({{ strtoupper(now()->format('D')) }})
                    </span>
                    @if($todaySchedule)
                        <span class="block text-sm font-bold text-charcoal mt-1 font-mono truncate">
                            {{ \Carbon\Carbon::parse($todaySchedule->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($todaySchedule->end_time)->format('g:i A') }}
                        </span>
                    @else
                        <span class="block text-sm font-semibold text-gray-500 mt-1 truncate">Rest Day / No Fixed Shift</span>
                    @endif
                </div>

                <div class="bg-softbg border border-gray-200/90 rounded-xl p-3.5 min-w-0">
                    <span class="block text-xs font-bold uppercase tracking-wider text-gray-500">
                        Today's Log
                    </span>
                    @if(!$todayAttendance || !$todayAttendance->time_in)
                        <span class="block text-sm font-semibold text-gray-500 mt-1 truncate">Not Timed In Yet</span>
                    @elseif(is_null($todayAttendance->time_out))
                        <span class="block text-sm font-bold text-forest mt-1 truncate">
                            In at {{ \Carbon\Carbon::parse($todayAttendance->time_in)->format('g:i A') }}
                        </span>
                    @else
                        <span class="block text-sm font-bold text-problue mt-1 font-mono truncate">
                            {{ \Carbon\Carbon::parse($todayAttendance->time_in)->format('g:i A') }} – {{ \Carbon\Carbon::parse($todayAttendance->time_out)->format('g:i A') }}
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right (5 cols): My Digital QR Pass -->
        <div class="xl:col-span-5 bg-gradient-to-br from-forest-dark via-forest to-emerald-800 text-white rounded-2xl shadow-sm p-5 sm:p-6 flex items-center justify-between gap-4 sm:gap-5 relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-36 h-36 rounded-full bg-white/5 pointer-events-none"></div>

            <div class="min-w-0 flex-1 flex flex-col justify-between h-full space-y-3 relative z-10">
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-white/15 text-xs font-bold uppercase tracking-wider text-emerald-100">
                        Digital ID Pass
                    </span>
                    <h3 class="text-lg sm:text-xl font-bold leading-tight mt-2">
                        Attendance QR
                    </h3>
                    <p class="text-xs sm:text-sm text-emerald-100/90 leading-relaxed mt-1">
                        Scan at the terminal upon arrival and departure.
                    </p>
                </div>

                @if(!empty($employee?->qr_code))
                    <div>
                        <button
                            type="button"
                            @click="qrZoomOpen = true"
                            class="px-4 py-2 rounded-xl bg-white text-forest hover:bg-emerald-50 text-xs font-bold shadow-xs transition cursor-pointer inline-flex items-center gap-1.5"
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
                    title="Tap to enlarge QR code"
                    class="bg-white p-2.5 sm:p-3 rounded-2xl shadow-md shrink-0 text-center cursor-pointer hover:scale-[1.03] transition-transform relative z-10"
                >
                    <div class="w-24 h-24 sm:w-28 sm:h-28 flex items-center justify-center mx-auto">
                        @if(class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class))
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(100)->margin(0)->generate($employee->qr_code) !!}
                        @else
                            <span class="font-mono text-xs font-bold text-charcoal">{{ $employee->qr_code }}</span>
                        @endif
                    </div>
                    <span class="block font-mono text-xs font-bold text-charcoal mt-1.5 tracking-tight">
                        {{ $employee->qr_code }}
                    </span>
                </button>
            @endif
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- 4 KPI SUMMARY CARDS (HOURS, LATE & ABSENT COUNTERS)                 -->
    <!-- =================================================================== -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">

        <!-- Weekly Hours -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500">This Week</span>
                <span class="w-8 h-8 rounded-xl bg-forest/10 text-forest flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-forest mt-3 leading-none tabular-nums flex items-baseline gap-1.5">
                <span>{{ number_format((float) $weeklyHours, 1) }}</span>
                <span class="text-xs font-bold text-gray-400">hrs</span>
            </p>
            <p class="text-xs text-gray-500 mt-2">Logged hours</p>
        </div>

        <!-- Monthly Hours -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500">This Month</span>
                <span class="w-8 h-8 rounded-xl bg-problue/10 text-problue flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold text-problue mt-3 leading-none tabular-nums flex items-baseline gap-1.5">
                <span>{{ number_format((float) $monthlyHours, 1) }}</span>
                <span class="text-xs font-bold text-gray-400">hrs</span>
            </p>
            <p class="text-xs text-gray-500 mt-2">{{ now()->format('F Y') }}</p>
        </div>

        <!-- Late Counter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Late Arrivals</span>
                <span class="w-8 h-8 rounded-xl bg-amber-500/15 text-amber-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
                    </svg>
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $lateCount > 0 ? 'text-amber-600' : 'text-charcoal' }} mt-3 leading-none tabular-nums">
                {{ $lateCount }}
            </p>
            <p class="text-xs text-gray-500 mt-2">This month</p>
        </div>

        <!-- Absent Counter -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Absences</span>
                <span class="w-8 h-8 rounded-xl bg-alertred/10 text-alertred flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <p class="text-2xl sm:text-3xl font-extrabold {{ $absentCount > 0 ? 'text-alertred' : 'text-charcoal' }} mt-3 leading-none tabular-nums">
                {{ $absentCount }}
            </p>
            <p class="text-xs text-gray-500 mt-2">This month</p>
        </div>

    </div>

    <!-- =================================================================== -->
    <!-- WEEKLY SCHEDULE STRIP (READ-ONLY)                                   -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-charcoal">My Weekly Schedule</h3>
            @if(Route::has('employee.schedule'))
                <a href="{{ route('employee.schedule') }}" class="text-xs sm:text-sm font-semibold text-problue hover:underline shrink-0">
                    Full Schedule &rarr;
                </a>
            @endif
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 {{ count($daysOfWeek) === 7 ? 'lg:grid-cols-7' : 'lg:grid-cols-6' }} gap-3">
            @foreach($daysOfWeek as $day)
                @php
                    $slot    = $scheduleMap->get(strtolower($day));
                    $isToday = strtolower(now()->format('l')) === strtolower($day);
                @endphp
                <div class="p-3.5 rounded-xl border flex flex-col justify-between min-h-[92px] {{ $isToday ? 'border-forest bg-forest/5 ring-1 ring-forest/20' : ($slot ? 'border-gray-200 bg-softbg' : 'border-gray-200/70 bg-gray-50/60') }}">
                    <div class="flex items-center justify-between gap-1.5">
                        <span class="text-xs font-bold uppercase tracking-wider {{ $isToday ? 'text-forest' : 'text-gray-500' }}">
                            {{ substr($day, 0, 3) }}
                        </span>
                        @if($isToday)
                            <span class="px-2 py-0.5 rounded-full bg-forest text-white text-xs font-bold">Today</span>
                        @elseif($slot)
                            <span class="w-1.5 h-1.5 rounded-full bg-forest/60"></span>
                        @endif
                    </div>

                    @if($slot)
                        <div class="mt-2.5 space-y-0.5">
                            <p class="font-mono text-xs sm:text-sm font-bold text-charcoal leading-tight">
                                {{ \Carbon\Carbon::parse($slot->start_time)->format('g:i A') }}
                            </p>
                            <p class="font-mono text-xs text-gray-500 leading-tight">
                                {{ \Carbon\Carbon::parse($slot->end_time)->format('g:i A') }}
                            </p>
                        </div>
                    @else
                        <p class="text-xs font-medium text-gray-400 mt-2.5">Rest Day</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- RECENT ATTENDANCE HISTORY (READ-ONLY)                               -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 sm:px-6 py-4 sm:py-5 border-b border-gray-200 flex items-center justify-between gap-2">
            <h3 class="text-base sm:text-lg font-bold text-charcoal">Recent Attendance Logs</h3>
            @if(Route::has('employee.attendance'))
                <a href="{{ route('employee.attendance') }}" class="text-xs sm:text-sm font-semibold text-problue hover:underline shrink-0">
                    View All &rarr;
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
                    <div class="space-y-1 min-w-0">
                        <p class="font-bold text-sm text-charcoal truncate">
                            {{ $logDate ? \Carbon\Carbon::parse($logDate)->format('M d, Y (D)') : '—' }}
                        </p>
                        <p class="font-mono text-xs text-gray-600">
                            In: <span class="font-bold text-charcoal">{{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}</span>
                            <span class="mx-1.5 text-gray-300">|</span>
                            Out:
                            @if($log->time_out)
                                <span class="font-bold text-charcoal">{{ \Carbon\Carbon::parse($log->time_out)->format('h:i A') }}</span>
                            @elseif($log->time_in)
                                <span class="font-sans font-bold text-forest">Active</span>
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </p>
                    </div>

                    <div class="text-right shrink-0 space-y-1">
                        @if($status === 'late')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold">Late</span>
                        @elseif($status === 'absent')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-alertred/15 text-alertred text-xs font-bold">Absent</span>
                        @elseif($status === 'undertime')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-problue/15 text-problue text-xs font-bold">Undertime</span>
                        @elseif($status === 'unscheduled')
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-forest text-xs font-bold">Present</span>
                        @else
                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-success/15 text-forest text-xs font-bold">On Time</span>
                        @endif

                        <p class="font-mono text-xs text-gray-500">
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
            <table class="w-full table-fixed text-left border-collapse">
                <colgroup>
                    <col class="w-[24%]">
                    <col class="w-[19%]">
                    <col class="w-[19%]">
                    <col class="w-[20%]">
                    <col class="w-[18%]">
                </colgroup>
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-500 font-bold">
                        <th class="px-5 sm:px-6 py-3.5 text-left">Date</th>
                        <th class="px-4 py-3.5 text-center">Time In</th>
                        <th class="px-4 py-3.5 text-center">Time Out</th>
                        <th class="px-4 py-3.5 text-center">Hours Worked</th>
                        <th class="px-5 sm:px-6 py-3.5 text-center">Status</th>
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
                            <td class="px-5 sm:px-6 py-3.5 font-bold whitespace-nowrap">
                                {{ $logDate ? \Carbon\Carbon::parse($logDate)->format('M d, Y (D)') : '—' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono tabular-nums text-sm text-center whitespace-nowrap">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono tabular-nums text-sm text-center whitespace-nowrap">
                                @if($log->time_out)
                                    {{ \Carbon\Carbon::parse($log->time_out)->format('h:i A') }}
                                @elseif($log->time_in)
                                    <span class="font-sans text-xs font-bold text-forest">Still Timed In</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-mono tabular-nums text-sm font-semibold text-center whitespace-nowrap">
                                {{ !is_null($hours) ? number_format((float) $hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 sm:px-6 py-3.5 text-center whitespace-nowrap">
                                @if($status === 'late')
                                    <span class="inline-flex items-center justify-center min-w-[86px] px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-800 text-xs font-bold">Late</span>
                                @elseif($status === 'absent')
                                    <span class="inline-flex items-center justify-center min-w-[86px] px-2.5 py-1 rounded-full bg-alertred/15 text-alertred text-xs font-bold">Absent</span>
                                @elseif($status === 'undertime')
                                    <span class="inline-flex items-center justify-center min-w-[86px] px-2.5 py-1 rounded-full bg-problue/15 text-problue text-xs font-bold">Undertime</span>
                                @elseif($status === 'unscheduled')
                                    <span class="inline-flex items-center justify-center min-w-[86px] px-2.5 py-1 rounded-full bg-emerald-500/15 text-forest text-xs font-bold">Present</span>
                                @else
                                    <span class="inline-flex items-center justify-center min-w-[86px] px-2.5 py-1 rounded-full bg-success/15 text-forest text-xs font-bold">On Time</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 sm:px-6 py-10 text-center text-gray-500">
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
                        <p class="text-xs text-emerald-100 uppercase tracking-wider mt-1">Wangjee Agribiotech</p>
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
                        <p class="text-xs text-gray-500 mt-2">
                            Hold your phone steady in front of the attendance camera.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

<style>
    [x-cloak] { display: none !important; }
</style>
@endsection
