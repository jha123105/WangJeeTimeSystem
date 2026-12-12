@extends('layouts.app')

@section('title', 'Attendance & Time-Tracking')
@section('page-title', 'Attendance & Time-Tracking')

@section('content')
<div class="space-y-5">

    <!-- Success / Error Flash Banners -->
    @if(session('success'))
        <div class="p-3.5 sm:p-4 rounded-2xl bg-success text-white shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span class="font-semibold text-xs sm:text-sm">{{ session('success') }}</span>
            </div>
            <button
                type="button"
                onclick="openScannerModal()"
                class="px-3 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-white text-xs font-bold shrink-0 cursor-pointer"
            >
                Scan Next
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-3.5 sm:p-4 rounded-2xl bg-alertred text-white shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
                </svg>
                <span class="font-semibold text-xs sm:text-sm">{{ session('error') }}</span>
            </div>
            <button
                type="button"
                onclick="openScannerModal()"
                class="px-3 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 text-white text-xs font-bold shrink-0 cursor-pointer"
            >
                Try Again
            </button>
        </div>
    @endif

    <!-- TIMEKEEPING KIOSK LAUNCH BAR -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 px-5 py-4 sm:px-6 sm:py-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-forest/10 text-forest flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base sm:text-lg font-bold text-charcoal leading-tight">Timekeeping Kiosk</h3>
                <p class="text-xs sm:text-sm text-gray-500 mt-0.5">Launch dedicated Kiosk display in a new tab for a second monitor, or use Quick Scan here.</p>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
            <a
                href="{{ route('admin.attendance.kiosk') }}"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                </svg>
                <span>Open Kiosk Tab (QR + PIN)</span>
            </a>

            <button
                type="button"
                onclick="openScannerModal()"
                class="inline-flex items-center justify-center gap-2 px-4 py-3 bg-softbg hover:bg-gray-200 border border-gray-300 text-charcoal text-sm font-semibold rounded-xl transition cursor-pointer"
            >
                <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>Quick Scan (Here)</span>
            </button>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- COMPACT POPUP MODAL: CAMERA QR + INLINE 6-DIGIT PIN                 -->
    <!-- =================================================================== -->
    <div
        id="attendance-terminal-modal"
        class="hidden fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4 overflow-y-auto"
        onclick="if (event.target === this) closeScannerModal()"
    >
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-md my-auto overflow-hidden">

            <!-- Modal Header -->
            <div class="bg-forest text-white px-4 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
                    <h3 class="text-sm font-bold">Timekeeping Terminal</h3>
                </div>

                <div class="flex items-center gap-2">
                    <span id="live-clock" class="px-2 py-0.5 rounded-md bg-white/15 text-white font-mono text-xs font-bold">
                        --:--:--
                    </span>
                    <button
                        type="button"
                        onclick="closeScannerModal()"
                        aria-label="Close terminal"
                        class="w-7 h-7 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold flex items-center justify-center cursor-pointer"
                    >
                        ✕
                    </button>
                </div>
            </div>

            <!-- Modal Body: Zero-Scroll Compact Layout -->
            <div class="p-4 space-y-4">

                <!-- 1. Camera Viewfinder -->
                <div>
                    <div id="qr-reader" class="w-full rounded-xl overflow-hidden border border-gray-300 bg-black min-h-[210px]"></div>

                    <div class="flex items-center justify-between gap-2 mt-2">
                        <p id="camera-status" class="text-xs text-gray-500 truncate">
                            Camera standby.
                        </p>
                        <button
                            type="button"
                            id="restart-camera-btn"
                            onclick="startQrScanner()"
                            class="text-xs font-semibold text-forest hover:underline shrink-0 cursor-pointer"
                        >
                            Restart Camera
                        </button>
                    </div>

                    <form id="qr-submit-form" method="POST" action="{{ route('admin.attendance.log') }}" class="hidden">
                        @csrf
                        <input type="hidden" name="method" value="qr">
                        <input type="hidden" name="code" id="qr-code-input">
                    </form>
                </div>

                <!-- Divider -->
                <div class="relative flex items-center justify-center">
                    <div class="border-t border-gray-200 w-full"></div>
                    <span class="bg-white px-2.5 text-[10px] font-bold uppercase tracking-wider text-gray-400 shrink-0">
                        Or Enter 6-Digit PIN
                    </span>
                    <div class="border-t border-gray-200 w-full"></div>
                </div>

                <!-- 2. Inline 6-Digit PIN Form -->
                <form method="POST" action="{{ route('admin.attendance.log') }}" class="flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="method" value="pin">

                    <label for="terminal-pin-input" class="sr-only">Employee 6-Digit PIN</label>
                    <input
                        id="terminal-pin-input"
                        type="text"
                        name="code"
                        inputmode="numeric"
                        maxlength="6"
                        pattern="\d{6}"
                        required
                        autocomplete="off"
                        placeholder="••••••"
                        oninput="this.value = this.value.replace(/\D/g, '').slice(0, 6)"
                        class="flex-1 min-w-0 px-3 py-2 text-center tracking-[0.3em] font-mono text-xl font-bold bg-softbg border border-gray-300 rounded-xl text-charcoal focus:bg-white focus:outline-none focus:ring-2 focus:ring-problue/40 focus:border-problue"
                    >

                    <button
                        type="submit"
                        class="px-4 py-2.5 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition cursor-pointer shrink-0"
                    >
                        Submit PIN
                    </button>
                </form>

                <p class="text-center text-[11px] text-gray-400">
                    1st scan logs <strong class="text-gray-600">Time In</strong> &bull; 2nd scan logs <strong class="text-gray-600">Time Out</strong>
                </p>

            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- ATTENDANCE LOG & STREAMLINED FILTERS                                -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-200 space-y-3.5">

            <!-- Header + Segmented Range Pills -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-bold text-charcoal">Attendance Logs</h3>
                    @if(method_exists($attendances, 'total'))
                        <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">
                            {{ $attendances->total() }}
                        </span>
                    @endif
                </div>

                <div class="inline-flex p-1 rounded-xl bg-softbg border border-gray-200/80 self-start sm:self-auto">
                    @php
                        $ranges = [
                            'today' => 'Today',
                            'week'  => 'Week',
                            'month' => 'Month',
                            'all'   => 'All',
                        ];
                    @endphp
                    @foreach($ranges as $key => $label)
                        <a
                            href="{{ route('admin.attendance', ['range' => $key, 'status' => $status, 'search' => $search]) }}"
                            class="px-3 py-1 rounded-lg text-xs font-semibold transition
                            {{ $range === $key ? 'bg-forest text-white shadow-2xs' : 'text-gray-600 hover:text-charcoal' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Single-Row Filter Controls -->
            <form method="GET" action="{{ route('admin.attendance') }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                <input type="hidden" name="range" value="{{ $range === 'custom' ? 'custom' : $range }}">

                <div class="relative flex-1 sm:max-w-xs">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search employee name..."
                        class="w-full pl-3.5 pr-8 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue transition"
                    >
                    <button
                        type="submit"
                        aria-label="Search"
                        class="absolute inset-y-0 right-2.5 flex items-center text-gray-400 hover:text-charcoal cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                    <select
                        name="status"
                        onchange="this.form.submit()"
                        class="w-full sm:w-auto px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue"
                    >
                        <option value="">All Statuses</option>
                        <option value="present" {{ $status === 'present' ? 'selected' : '' }}>Present</option>
                        <option value="unscheduled" {{ $status === 'unscheduled' ? 'selected' : '' }}>Unscheduled</option>
                        <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Late</option>
                        <option value="undertime" {{ $status === 'undertime' ? 'selected' : '' }}>Undertime</option>
                        <option value="absent" {{ $status === 'absent' ? 'selected' : '' }}>Absent</option>
                    </select>

                    <input
                        type="date"
                        name="date"
                        value="{{ $date !== '' ? $date : ($range === 'today' ? now()->toDateString() : '') }}"
                        onchange="this.form.range.value='custom'; this.form.submit()"
                        class="w-full min-h-[38px] sm:w-auto px-3 py-2 bg-softbg border border-gray-300 rounded-xl text-xs sm:text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue"
                    >
                </div>

                @if($range !== 'today' || $status || $search || $date)
                    <a href="{{ route('admin.attendance') }}" class="text-xs font-semibold text-gray-500 hover:text-alertred transition self-start sm:self-center">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- MOBILE VIEW: CLEAN ATTENDANCE CARDS -->
        <div class="md:hidden divide-y divide-gray-200">
            @forelse($attendances as $log)
                @php
                    $st = strtolower((string) $log->status);
                    $badgeClass = match($st) {
                        'late', 'absent' => 'bg-alertred/15 text-alertred',
                        'undertime'      => 'bg-warning/25 text-amber-800',
                        'unscheduled'    => 'bg-problue/15 text-problue',
                        default          => 'bg-success/15 text-forest',
                    };
                    $badgeLabel = match($st) {
                        'present'     => 'Present',
                        'unscheduled' => 'Unscheduled',
                        default       => ucfirst($st),
                    };
                @endphp
                <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-charcoal truncate">{{ $log->employee?->full_name ?? 'Archived Staff' }}</p>
                            <p class="text-xs text-gray-500 truncate">
                                {{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}
                                @if($log->employee?->position)
                                    &bull; {{ $log->employee->position }}
                                @endif
                            </p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase shrink-0 {{ $badgeClass }}">
                            {{ $badgeLabel }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center">
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-400 font-semibold">Time In</span>
                            <span class="block font-mono text-xs font-bold text-charcoal mt-0.5">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('g:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-400 font-semibold">Time Out</span>
                            @if($log->time_out)
                                <span class="block font-mono text-xs font-bold text-charcoal mt-0.5">
                                    {{ \Carbon\Carbon::parse($log->time_out)->format('g:i A') }}
                                </span>
                            @elseif($log->time_in && $st !== 'absent')
                                <span class="block text-[11px] font-semibold text-forest mt-0.5">On duty</span>
                            @else
                                <span class="block font-mono text-xs text-gray-400 mt-0.5">—</span>
                            @endif
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-400 font-semibold">Hours</span>
                            <span class="block font-mono text-xs font-bold text-problue mt-0.5">
                                {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . 'h' : '—' }}
                                <span class="font-sans text-[10px] font-normal text-gray-400 uppercase">{{ $log->method ?? 'qr' }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-gray-500">
                    No attendance logs found for the selected filter.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: 6-COLUMN SCANNABLE TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-500 font-bold">
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Time In</th>
                        <th class="px-5 py-3.5">Time Out</th>
                        <th class="px-5 py-3.5">Hours</th>
                        <th class="px-5 py-3.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($attendances as $log)
                        @php
                            $st = strtolower((string) $log->status);
                            $badgeClass = match($st) {
                                'late', 'absent' => 'bg-alertred/15 text-alertred',
                                'undertime'      => 'bg-warning/25 text-amber-800',
                                'unscheduled'    => 'bg-problue/15 text-problue',
                                default          => 'bg-success/15 text-forest',
                            };
                            $badgeLabel = match($st) {
                                'present'     => 'Present',
                                'unscheduled' => 'Unscheduled',
                                default       => ucfirst($st),
                            };
                        @endphp
                        <tr class="hover:bg-softbg/60 transition">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-charcoal">{{ $log->employee?->full_name ?? 'Archived Staff' }}</p>
                                @if($log->employee?->position)
                                    <p class="text-xs text-gray-500">{{ $log->employee->position }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-600 whitespace-nowrap">
                                {{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold whitespace-nowrap">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('g:i A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-xs whitespace-nowrap">
                                @if($log->time_out)
                                    <span class="font-mono font-semibold">
                                        {{ \Carbon\Carbon::parse($log->time_out)->format('g:i A') }}
                                    </span>
                                @elseif($log->time_in && $st !== 'absent')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-forest">
                                        <span class="w-1.5 h-1.5 rounded-full bg-forest"></span>
                                        On duty
                                    </span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono text-xs font-bold text-charcoal">
                                        {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . 'h' : '—' }}
                                    </span>
                                    @if($log->time_in)
                                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-[10px] font-bold uppercase text-gray-500">
                                            {{ $log->method ?? 'qr' }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-500">
                                No attendance logs found for the selected filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="px-4 sm:px-5 py-3.5 border-t border-gray-200 bg-gray-50">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>

</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
    let html5QrCode   = null;
    let isScanning    = false;
    let isSubmitting  = false;

    function updateLiveClock() {
        const el = document.getElementById('live-clock');
        if (!el) return;
        const now = new Date();
        el.textContent = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true
        });
    }
    setInterval(updateLiveClock, 1000);
    updateLiveClock();

    function openScannerModal() {
        const modal = document.getElementById('attendance-terminal-modal');
        modal.classList.remove('hidden');
        isSubmitting = false;
        startQrScanner();
    }

    async function closeScannerModal() {
        const modal = document.getElementById('attendance-terminal-modal');
        modal.classList.add('hidden');
        await stopQrScanner();
    }

    async function stopQrScanner() {
        if (html5QrCode && isScanning) {
            try {
                await html5QrCode.stop();
            } catch (e) {
                // Ignore stop race conditions
            }
        }
        isScanning = false;
    }

    async function startQrScanner() {
        const statusEl = document.getElementById('camera-status');
        if (typeof Html5Qrcode === 'undefined') {
            if (statusEl) statusEl.textContent = 'QR scanner library failed to load. Use the 6-digit PIN below.';
            return;
        }

        await stopQrScanner();

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('qr-reader');
        }

        if (statusEl) statusEl.textContent = 'Starting camera...';

        const config = { fps: 10, qrbox: { width: 210, height: 210 } };
        const onScanSuccess = async (decodedText) => {
            if (isSubmitting) return;
            isSubmitting = true;
            if (statusEl) statusEl.textContent = 'QR detected! Recording attendance...';
            await stopQrScanner();
            document.getElementById('qr-code-input').value = decodedText.trim();
            document.getElementById('qr-submit-form').submit();
        };

        try {
            await html5QrCode.start({ facingMode: 'environment' }, config, onScanSuccess, () => {});
            isScanning = true;
            if (statusEl) statusEl.textContent = 'Camera active — ready to scan QR ID.';
        } catch (err) {
            try {
                const cameras = await Html5Qrcode.getCameras();
                if (cameras && cameras.length > 0) {
                    await html5QrCode.start(cameras[0].id, config, onScanSuccess, () => {});
                    isScanning = true;
                    if (statusEl) statusEl.textContent = 'Camera active — ready to scan QR ID.';
                } else if (statusEl) {
                    statusEl.textContent = 'No camera detected. Enter 6-digit PIN below.';
                }
            } catch (fallbackErr) {
                if (statusEl) statusEl.textContent = 'Camera unavailable. Enter 6-digit PIN below.';
            }
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('attendance-terminal-modal');
            if (modal && !modal.classList.contains('hidden')) {
                closeScannerModal();
            }
        }
    });
</script>
@endsection