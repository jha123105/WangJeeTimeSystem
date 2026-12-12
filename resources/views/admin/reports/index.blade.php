@extends('layouts.app')

@section('title', 'Attendance Reports')
@section('page-title', 'Attendance Reports & Exports')

@section('content')
@php
    $search = $search ?? trim((string) request()->get('search', ''));
    $exportParams = array_filter([
        'start_date' => $startDate,
        'end_date'   => $endDate,
        'status'     => $status,
        'search'     => $search,
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="space-y-5 min-w-0">

    <!-- Filter & One-Click Export Bar -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 space-y-4">
        <!-- Row 1: One-Click Period Presets (Daily / Weekly / Monthly) -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 pb-3.5 border-b border-gray-100">
            <span class="text-xs font-bold uppercase tracking-wider text-charcoal">One-Click Reports:</span>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.reports', array_filter(['period' => 'daily', 'status' => $status, 'search' => $search])) }}"
                    class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ ($period ?? '') === 'daily' ? 'bg-forest text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                >
                    Daily Report (Today)
                </a>
                <a
                    href="{{ route('admin.reports', array_filter(['period' => 'weekly', 'status' => $status, 'search' => $search])) }}"
                    class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ ($period ?? '') === 'weekly' ? 'bg-forest text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                >
                    Weekly Report
                </a>
                <a
                    href="{{ route('admin.reports', array_filter(['period' => 'monthly', 'status' => $status, 'search' => $search])) }}"
                    class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ ($period ?? '') === 'monthly' ? 'bg-forest text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                >
                    Monthly Report
                </a>
            </div>
        </div>

        <!-- Row 2 & 3: Balanced 4-Column Filter Grid + Aligned Action Row -->
        <form method="GET" action="{{ route('admin.reports') }}" class="space-y-3.5">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-bold text-charcoal mb-1.5">Start Date</label>
                    <input
                        type="date"
                        name="start_date"
                        value="{{ $startDate }}"
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-charcoal mb-1.5">End Date</label>
                    <input
                        type="date"
                        name="end_date"
                        value="{{ $endDate }}"
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue"
                    >
                </div>

                <div>
                    <label class="block text-xs font-bold text-charcoal mb-1.5">Status</label>
                    <select
                        name="status"
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue"
                    >
                        <option value="">All Statuses</option>
                        <option value="present" {{ $status === 'present' ? 'selected' : '' }}>On Time</option>
                        <option value="unscheduled" {{ $status === 'unscheduled' ? 'selected' : '' }}>Unscheduled</option>
                        <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Late</option>
                        <option value="undertime" {{ $status === 'undertime' ? 'selected' : '' }}>Undertime</option>
                        <option value="absent" {{ $status === 'absent' ? 'selected' : '' }}>Absent</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-charcoal mb-1.5">Employee / Role</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Filter by name or role..."
                        class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue"
                    >
                </div>
            </div>

            <div class="pt-1 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
                <div class="flex items-center gap-2.5">
                    <button type="submit" class="flex-1 sm:flex-initial px-5 py-2.5 bg-problue hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer">
                        Generate Report
                    </button>

                    @if($status !== '' || $search !== '' || ($period ?? '') !== '')
                        <a
                            href="{{ route('admin.reports') }}"
                            class="px-4 py-2.5 bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold rounded-xl transition"
                        >
                            Reset
                        </a>
                    @endif
                </div>

                <!-- One-Click Exports (Both Excel & PDF) -->
                <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                    <a
                        href="{{ route('admin.reports.export.csv', $exportParams) }}"
                        class="text-center px-4 py-2.5 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-xs transition"
                    >
                        Export Excel
                    </a>

                    <a
                        href="{{ route('admin.reports.export.pdf', $exportParams) }}"
                        class="text-center px-4 py-2.5 bg-charcoal hover:bg-gray-800 text-white text-sm font-bold rounded-xl shadow-xs transition"
                    >
                        Export PDF
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Summary Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-bold text-gray-500 uppercase">Total Logs</p>
            <p class="text-2xl font-extrabold text-charcoal mt-1">{{ $summary['total_logs'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-bold text-gray-500 uppercase">On Time</p>
            <p class="text-2xl font-extrabold text-forest mt-1">{{ $summary['present'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-bold text-gray-500 uppercase">Late</p>
            <p class="text-2xl font-extrabold text-alertred mt-1">{{ $summary['late'] }}</p>
        </div>
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-bold text-gray-500 uppercase">Absent</p>
            <p class="text-2xl font-extrabold text-alertred mt-1">{{ $summary['absent'] ?? 0 }}</p>
        </div>
        <div class="col-span-2 sm:col-span-1 bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <p class="text-xs font-bold text-gray-500 uppercase">Total Hours</p>
            <p class="text-2xl font-extrabold text-problue mt-1">{{ number_format($summary['total_hours'], 2) }} hrs</p>
        </div>
    </div>

    <!-- Report Container -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">

        <!-- MOBILE VIEW: REPORT CARDS (No Horizontal Scroll) -->
        <div class="lg:hidden divide-y divide-gray-200">
            @forelse($logs as $log)
                @php
                    $st = strtolower((string) $log->status);
                    $badgeClass = match($st) {
                        'late', 'absent' => 'bg-alertred/15 text-alertred',
                        'undertime'      => 'bg-warning/25 text-amber-800',
                        'unscheduled'    => 'bg-problue/15 text-problue',
                        default          => 'bg-success/15 text-forest',
                    };
                    $badgeLabel = match($st) {
                        'present'     => 'On Time',
                        'unscheduled' => 'Unscheduled',
                        default       => ucfirst($st),
                    };
                @endphp
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-base text-charcoal truncate">{{ $log->employee->full_name ?? 'N/A' }}</p>
                            <p class="text-sm text-gray-500 truncate">{{ $log->employee->position ?? '' }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase {{ $badgeClass }}">
                                {{ $badgeLabel }}
                            </span>
                            @if(($log->undertime_minutes ?? 0) > 0)
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-warning/20 text-amber-800">
                                    Undertime: {{ $log->undertime_minutes }}m
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span>{{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}</span>
                        <span class="uppercase font-semibold text-gray-600">
                            {{ $log->method ? 'Via ' . $log->method : 'System' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center">
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-xs uppercase text-gray-500 font-semibold">Time In</span>
                            <span class="block font-mono text-sm font-bold text-charcoal mt-0.5">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-xs uppercase text-gray-500 font-semibold">Time Out</span>
                            <span class="block font-mono text-sm font-bold text-charcoal mt-0.5">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-xs uppercase text-gray-500 font-semibold">Hours</span>
                            <span class="block font-mono text-sm font-bold text-problue mt-0.5">
                                {{ ($log->total_hours ?? 0) > 0 ? number_format($log->total_hours, 2) . 'h' : '—' }}
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center text-base text-gray-500">
                    No records found for the selected filters.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: REPORT TABLE (FITS 100% WIDTH) -->
        <div class="hidden lg:block">
            <table class="w-full table-fixed text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-600 font-bold">
                        <th class="w-[24%] px-4 xl:px-5 py-4">Employee</th>
                        <th class="w-[13%] px-3 xl:px-4 py-4">Date</th>
                        <th class="w-[14%] px-3 xl:px-4 py-4">Time In</th>
                        <th class="w-[14%] px-3 xl:px-4 py-4">Time Out</th>
                        <th class="w-[11%] px-3 xl:px-4 py-4">Total Hours</th>
                        <th class="w-[9%] px-3 xl:px-4 py-4">Method</th>
                        <th class="w-[15%] px-3 xl:px-4 py-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($logs as $log)
                        @php
                            $st = strtolower((string) $log->status);
                            $badgeClass = match($st) {
                                'late', 'absent' => 'bg-alertred/15 text-alertred',
                                'undertime'      => 'bg-warning/25 text-amber-800',
                                'unscheduled'    => 'bg-problue/15 text-problue',
                                default          => 'bg-success/15 text-forest',
                            };
                            $badgeLabel = match($st) {
                                'present'     => 'On Time',
                                'unscheduled' => 'Unscheduled',
                                default       => ucfirst($st),
                            };
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-4 xl:px-5 py-3.5">
                                <p class="text-base font-bold text-charcoal truncate" title="{{ $log->employee->full_name ?? 'N/A' }}">
                                    {{ $log->employee->full_name ?? 'N/A' }}
                                </p>
                                <p class="text-sm font-normal text-gray-500 truncate" title="{{ $log->employee->position ?? '' }}">
                                    {{ $log->employee->position ?? '' }}
                                </p>
                            </td>
                            <td class="px-3 xl:px-4 py-3.5 text-sm whitespace-nowrap">
                                {{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-3 xl:px-4 py-3.5 font-mono text-sm whitespace-nowrap">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-3 xl:px-4 py-3.5 font-mono text-sm whitespace-nowrap">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-3 xl:px-4 py-3.5 font-mono text-sm whitespace-nowrap">
                                {{ ($log->total_hours ?? 0) > 0 ? number_format($log->total_hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-3 xl:px-4 py-3.5 uppercase text-xs font-bold text-gray-500 whitespace-nowrap">
                                {{ $log->method ?: '—' }}
                            </td>
                            <td class="px-3 xl:px-4 py-3.5 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase {{ $badgeClass }}">
                                        {{ $badgeLabel }}
                                    </span>
                                    @if(($log->undertime_minutes ?? 0) > 0)
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-warning/20 text-amber-800">
                                            -{{ $log->undertime_minutes }}m UT
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-base text-gray-500">
                                No records found for the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-4 sm:px-5 py-4 border-t border-gray-200 bg-gray-50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
