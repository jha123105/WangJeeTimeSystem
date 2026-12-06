@extends('layouts.app')

@section('title', 'Attendance & Time-Tracking')
@section('page-title', 'Attendance & Time-Tracking')

@section('content')
<div class="space-y-6">

    <!-- Success / Error Flash Banners -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-success text-white shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span class="font-semibold text-sm sm:text-base">{{ session('success') }}</span>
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
        <div class="p-4 rounded-xl bg-alertred text-white shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
                </svg>
                <span class="font-semibold text-sm sm:text-base">{{ session('error') }}</span>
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

    <!-- TOP ACTION BAR: TRIGGER BUTTON FOR QR & 6-DIGIT PIN MODAL -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h3 class="text-base sm:text-lg font-extrabold text-charcoal">Attendance Timekeeping Terminal</h3>
            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                Launch the QR Camera &amp; 6-Digit PIN terminal popup to record employee Time In and Time Out.
            </p>
        </div>

        <button
            type="button"
            onclick="openScannerModal()"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-5 py-3 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-sm transition cursor-pointer shrink-0"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            <span>Scan QR / Enter 6-Digit PIN</span>
        </button>
    </div>

    <!-- =================================================================== -->
    <!-- POPUP MODAL: CAMERA QR SCANNER (TOP) + 6-DIGIT PIN ENTRY (BELOW)    -->
    <!-- =================================================================== -->
    <div
        id="attendance-terminal-modal"
        class="hidden fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-3 sm:p-4 overflow-y-auto"
        onclick="if (event.target === this) closeScannerModal()"
    >
        <div class="bg-white rounded-2xl shadow-2xl border border-gray-200 w-full max-w-lg my-auto overflow-hidden">

            <!-- Modal Header -->
            <div class="bg-forest text-white px-5 py-3.5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                    </svg>
                    <div>
                        <h3 class="text-sm sm:text-base font-extrabold leading-none">Timekeeping Terminal</h3>
                        <p class="text-[11px] text-emerald-100 mt-0.5">Scan QR ID or enter 6-digit PIN below</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span id="live-clock" class="px-2.5 py-1 rounded-lg bg-white/15 text-white font-mono text-xs font-bold">
                        --:--:--
                    </span>
                    <button
                        type="button"
                        onclick="closeScannerModal()"
                        aria-label="Close terminal"
                        class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white font-bold flex items-center justify-center cursor-pointer"
                    >
                        ✕
                    </button>
                </div>
            </div>

            <!-- Modal Body: Stacked Vertically (Camera Top -> 6-Digit PIN Below) -->
            <div class="p-4 sm:p-5 space-y-5 max-h-[85vh] overflow-y-auto">

                <!-- 1. TOP SECTION: CAMERA QR SCANNER -->
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <div>
                            <h4 class="text-sm font-bold text-charcoal">1. Camera QR Scanner</h4>
                            <p class="text-xs text-gray-500">Hold employee QR ID inside the camera frame.</p>
                        </div>
                        <button
                            type="button"
                            id="restart-camera-btn"
                            onclick="startQrScanner()"
                            class="px-3 py-1.5 bg-forest hover:bg-forest-dark text-white text-xs font-semibold rounded-lg transition cursor-pointer shrink-0"
                        >
                            Restart Camera
                        </button>
                    </div>

                    <div id="qr-reader" class="w-full rounded-xl overflow-hidden border-2 border-forest/30 bg-black min-h-[220px]"></div>
                    <p id="camera-status" class="text-center text-xs text-gray-500 mt-1.5">
                        Camera standby.
                    </p>

                    <form id="qr-submit-form" method="POST" action="{{ route('admin.attendance.log') }}" class="hidden">
                        @csrf
                        <input type="hidden" name="method" value="qr">
                        <input type="hidden" name="code" id="qr-code-input">
                    </form>
                </div>

                <!-- 2. BOTTOM SECTION: 6-DIGIT MANUAL PIN ENTRY -->
                <div class="pt-4 border-t border-gray-200">
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <div>
                            <h4 class="text-sm font-bold text-charcoal">2. Manual 6-Digit PIN Entry</h4>
                            <p class="text-xs text-gray-500">Backup option if QR ID is unavailable.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-md bg-warning/25 text-amber-800 text-[10px] font-bold uppercase tracking-wider">
                            6-Digit PIN
                        </span>
                    </div>

                    <form method="POST" action="{{ route('admin.attendance.log') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="method" value="pin">

                        <div>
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
                                class="w-full px-4 py-2.5 text-center tracking-[0.35em] font-mono text-2xl font-bold bg-softbg border border-gray-300 rounded-xl text-charcoal focus:bg-white focus:outline-none focus:ring-2 focus:ring-problue/40 focus:border-problue"
                            >
                        </div>

                        <button
                            type="submit"
                            class="w-full py-2.5 bg-problue hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
                        >
                            Submit 6-Digit PIN
                        </button>
                    </form>

                    <div class="mt-3 pt-2.5 border-t border-gray-100 text-[11px] text-gray-500 flex flex-wrap justify-between gap-1">
                        <span><strong class="text-charcoal">1st entry:</strong> Time In</span>
                        <span><strong class="text-charcoal">2nd entry:</strong> Time Out &amp; Hours</span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- LIVE ATTENDANCE LOG & FILTERS -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-200 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h3 class="text-base font-bold text-charcoal">Live Attendance Log</h3>

                <!-- Quick Range Filter Tabs -->
                <div class="flex flex-wrap gap-1.5">
                    @php
                        $ranges = [
                            'today' => "Today's Log",
                            'week'  => 'This Week',
                            'month' => 'This Month',
                            'all'   => 'All Logs',
                        ];
                    @endphp
                    @foreach($ranges as $key => $label)
                        <a
                            href="{{ route('admin.attendance', ['range' => $key, 'status' => $status, 'search' => $search]) }}"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition
                            {{ $range === $key ? 'bg-forest text-white shadow-sm' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Detailed Filter Controls -->
            <form method="GET" action="{{ route('admin.attendance') }}" class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2.5">
                <input type="hidden" name="range" value="{{ $range === 'custom' ? 'custom' : $range }}">

                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search employee name..."
                    class="w-full sm:w-auto px-3.5 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal focus:outline-none focus:border-problue"
                >

                <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                    <input
                        type="date"
                        name="date"
                        value="{{ $date }}"
                        onchange="this.form.range.value='custom'; this.form.submit()"
                        class="w-full sm:w-auto px-3 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal"
                    >

                    <select
                        name="status"
                        onchange="this.form.submit()"
                        class="w-full sm:w-auto px-3 py-2 bg-softbg border border-gray-300 rounded-lg text-xs sm:text-sm text-charcoal"
                    >
                        <option value="">All Statuses</option>
                        <option value="present" {{ $status === 'present' ? 'selected' : '' }}>Present (On Time)</option>
                        <option value="unscheduled" {{ $status === 'unscheduled' ? 'selected' : '' }}>Unscheduled (Verbal)</option>
                        <option value="late" {{ $status === 'late' ? 'selected' : '' }}>Late</option>
                        <option value="undertime" {{ $status === 'undertime' ? 'selected' : '' }}>Undertime</option>
                        <option value="absent" {{ $status === 'absent' ? 'selected' : '' }}>Absent</option>
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 sm:flex-initial px-3.5 py-2 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-lg transition cursor-pointer">
                        Filter
                    </button>

                    @if($range !== 'today' || $status || $search || $date)
                        <a href="{{ route('admin.attendance') }}" class="text-xs text-gray-500 hover:text-alertred underline ml-1">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- MOBILE VIEW: ATTENDANCE LOG CARDS -->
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
                            <p class="text-xs text-gray-500 truncate">{{ $log->employee?->position ?? '' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold uppercase shrink-0 {{ $badgeClass }}">
                            {{ $badgeLabel }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-gray-500">
                        <span>{{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}</span>
                        <span class="uppercase font-semibold text-gray-600">Via {{ $log->method ?? 'qr' }}</span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center">
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Time In</span>
                            <span class="block font-mono text-[11px] font-bold text-charcoal mt-0.5">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Time Out</span>
                            <span class="block font-mono text-[11px] font-bold text-charcoal mt-0.5">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i A') : '—' }}
                            </span>
                        </div>
                        <div class="bg-softbg rounded-lg py-1.5 px-1">
                            <span class="block text-[10px] uppercase text-gray-500 font-semibold">Hours</span>
                            <span class="block font-mono text-[11px] font-bold text-problue mt-0.5">
                                {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . 'h' : '—' }}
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

        <!-- DESKTOP VIEW: ATTENDANCE LOG TABLE -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                        <th class="px-5 py-3.5">Employee</th>
                        <th class="px-5 py-3.5">Date</th>
                        <th class="px-5 py-3.5">Time In</th>
                        <th class="px-5 py-3.5">Time Out</th>
                        <th class="px-5 py-3.5">Total Hours</th>
                        <th class="px-5 py-3.5">Method</th>
                        <th class="px-5 py-3.5">Status</th>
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
                            <td class="px-5 py-3.5 font-semibold">
                                {{ $log->employee?->full_name ?? 'Archived Staff' }}
                                <span class="block text-xs font-normal text-gray-500">{{ $log->employee?->position ?? '' }}</span>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                {{ $log->date ? \Carbon\Carbon::parse($log->date)->format('M d, Y') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('h:i:s A') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs whitespace-nowrap">
                                {{ $log->total_hours > 0 ? number_format($log->total_hours, 2) . ' hrs' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 uppercase text-xs font-semibold text-gray-500">
                                {{ $log->method ?? 'qr' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold uppercase {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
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

        const config = { fps: 10, qrbox: { width: 220, height: 220 } };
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
                    statusEl.textContent = 'No camera detected. Please use the 6-digit PIN below.';
                }
            } catch (fallbackErr) {
                if (statusEl) statusEl.textContent = 'Camera permission denied or unavailable. Use the 6-digit PIN below.';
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