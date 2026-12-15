<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Attendance Kiosk Terminal — WangjeeTime</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('wja-icon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icon-192.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#2E7D32',
                        'forest-dark': '#1B5E20',
                        problue: '#1565C0',
                        softbg: '#F5F7FA',
                        charcoal: '#333333',
                        success: '#4CAF50',
                        warning: '#FFC107',
                        alertred: '#F44336',
                    }
                }
            }
        }
    </script>
    <style>
        /* Stretch webcam stream edge-to-edge with zero outer dead space */
        #kiosk-qr-reader {
            width: 100% !important;
            height: 100% !important;
            border: none !important;
            position: relative !important;
            overflow: hidden !important;
            background: #0f172a;
        }
        #kiosk-qr-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            transform: scaleX(-1);
        }
        #kiosk-qr-reader #qr-shaded-region {
            border-radius: 0.75rem;
        }
    </style>
</head>
<body class="min-h-screen lg:h-screen lg:overflow-hidden bg-softbg text-charcoal font-sans antialiased flex flex-col">

    <!-- Compact Top Kiosk Header -->
    <header class="bg-forest text-white shadow-sm px-4 sm:px-6 py-2.5 flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-white flex items-center justify-center shadow-sm shrink-0">
                <svg class="w-7 h-7 sm:w-8 sm:h-8" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="32" cy="34" r="26" stroke="#166534" stroke-width="2" stroke-dasharray="3 3" opacity="0.35"/>
                    <path d="M32 22C32 14 25 9 18 11C19 17 25 21 32 22Z" fill="#16A34A"/>
                    <path d="M32 22C32 14 39 9 46 11C45 17 39 21 32 22Z" fill="#22C55E"/>
                    <path d="M32 22C29 14 29 7 32 4C35 7 35 14 32 22Z" fill="#15803D"/>
                    <path d="M17 24C22 22 42 22 47 24L45 27C40 25.5 24 25.5 19 27L17 24Z" fill="#92400E"/>
                    <path d="M15 28.5C21 26.8 43 26.8 49 28.5L48 31C42 29.5 22 29.5 16 31L15 28.5Z" fill="#78350F"/>
                    <text x="32" y="42.5" text-anchor="middle" font-family="system-ui, -apple-system, sans-serif" font-weight="900" font-size="13.5" letter-spacing="0.5" fill="#166534">WJA</text>
                    <path d="M16 45.5H48L45.5 52C44.5 54 42.5 55 40 55H24C21.5 55 19.5 54 18.5 52L16 45.5Z" fill="#78350F"/>
                    <path d="M25 46L22 51M32 46V52.5M39 46L42 51M28.5 48.5L26 52.5M35.5 48.5L38 52.5" stroke="#FDE68A" stroke-width="1.3" stroke-linecap="round"/>
                </svg>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="text-base sm:text-xl font-extrabold tracking-tight truncate">WangjeeTime Kiosk</h1>
                    <span class="hidden sm:inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-white/15 text-xs font-bold uppercase tracking-wider shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-300 animate-pulse"></span>
                        Live Terminal
                    </span>
                </div>
                <p class="text-xs text-emerald-100 truncate">{{ $companyName }} &bull; QR Badge or 6-Digit PIN</p>
            </div>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <div class="text-right">
                <div id="kiosk-clock" class="font-mono text-base sm:text-2xl font-extrabold tracking-tight leading-none">
                    --:--:--
                </div>
                <div class="text-xs text-emerald-100 mt-0.5">
                    <span class="sm:hidden">{{ now()->format('D, M j') }}</span>
                    <span class="hidden sm:inline">{{ now()->format('l, F j, Y') }}</span>
                </div>
            </div>

            <button
                type="button"
                onclick="toggleFullscreen()"
                title="Toggle Fullscreen"
                class="hidden md:inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs sm:text-sm font-semibold transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                </svg>
                <span>Fullscreen</span>
            </button>
        </div>
    </header>

    <!-- Floating Scan Result Toast -->
    <div id="kiosk-banner" class="hidden fixed top-16 left-1/2 -translate-x-1/2 z-50 w-[94%] max-w-2xl rounded-2xl px-4 py-3.5 shadow-xl flex items-center justify-between gap-3 transition-all">
        <div class="flex items-center gap-3 min-w-0">
            <div id="kiosk-banner-icon" class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center shrink-0"></div>
            <div class="min-w-0">
                <p id="kiosk-banner-title" class="text-xs font-extrabold uppercase tracking-wider opacity-90"></p>
                <p id="kiosk-banner-message" class="text-sm sm:text-base font-bold leading-snug"></p>
            </div>
        </div>
        <button
            type="button"
            onclick="hideBanner()"
            class="px-3 py-1.5 rounded-xl bg-white/20 hover:bg-white/30 text-xs sm:text-sm font-bold shrink-0 cursor-pointer"
        >
            Dismiss
        </button>
    </div>

    <!-- Mobile Mode Switcher -->
    <div class="lg:hidden px-3 pt-2.5 shrink-0">
        <div class="grid grid-cols-2 gap-1.5 p-1 bg-white rounded-xl border border-gray-200 shadow-2xs">
            <button
                type="button"
                id="mobile-tab-terminal"
                onclick="switchMobileKioskTab('terminal')"
                class="py-2 px-3 rounded-lg text-xs sm:text-sm font-bold bg-forest text-white shadow-2xs transition cursor-pointer"
            >
                QR Scanner &amp; PIN
            </button>
            <button
                type="button"
                id="mobile-tab-logs"
                onclick="switchMobileKioskTab('logs')"
                class="py-2 px-3 rounded-lg text-xs sm:text-sm font-bold text-gray-600 hover:text-charcoal transition cursor-pointer flex items-center justify-center gap-1.5"
            >
                <span>Recent Scans</span>
                <span id="kiosk-mobile-logs-count" class="px-1.5 py-0.5 rounded-full bg-gray-100 text-gray-700 text-xs font-extrabold">
                    {{ $recentLogs->count() }}
                </span>
            </button>
        </div>
    </div>

    <!-- Two-Panel Kiosk Workspace: Left (Cam Above + PIN Below) | Right (Logs) -->
    <main class="flex-1 min-h-0 w-full px-3 sm:px-5 lg:px-6 py-2.5 lg:py-3.5 flex flex-col">

        <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 gap-3.5 lg:gap-5 items-stretch">

            <!-- LEFT PANEL: STRETCHED QR CAMERA ABOVE + COMPACT 6-DIGIT PIN BELOW -->
            <div id="kiosk-panel-terminal" class="lg:col-span-5 flex flex-col gap-3 min-h-0">

                <!-- 1. Full-Width QR Camera Card -->
                <section class="bg-white rounded-2xl shadow-sm border border-gray-200 p-3.5 flex-1 min-h-[260px] flex flex-col justify-between gap-2.5">
                    <div class="flex items-center justify-between gap-2 shrink-0">
                        <div class="min-w-0">
                            <h2 class="text-sm sm:text-base font-bold text-charcoal leading-tight">1. QR Code Camera</h2>
                            <p class="text-xs text-gray-500 truncate">Align your QR badge inside the square reticle.</p>
                        </div>
                        <button
                            type="button"
                            onclick="startKioskScanner()"
                            class="px-3 py-1.5 rounded-lg bg-forest/10 hover:bg-forest/15 text-forest text-xs font-bold transition cursor-pointer shrink-0"
                        >
                            Restart
                        </button>
                    </div>

                    <!-- Full-Width Edge-to-Edge Camera Container -->
                    <div class="flex-1 min-h-[190px] w-full rounded-xl overflow-hidden border-2 border-gray-300 bg-slate-900 shadow-inner relative">
                        <div id="kiosk-qr-reader"></div>
                    </div>

                    <div class="flex items-center justify-between text-xs bg-softbg rounded-lg px-3 py-1.5 border border-gray-200 shrink-0">
                        <span id="kiosk-camera-status" class="font-medium text-gray-600 truncate">Initializing camera...</span>
                        <span class="text-xs font-bold text-forest uppercase tracking-wider shrink-0 ml-2">Auto In / Out</span>
                    </div>
                </section>

                <!-- 2. Compact Backup 6-Digit PIN Card -->
                <section class="bg-white rounded-2xl shadow-sm border border-gray-200 p-3.5 shrink-0 flex flex-col gap-2">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-charcoal leading-tight">2. Backup 6-Digit PIN</h2>
                        <p class="text-xs text-gray-500">Enter your 6-digit PIN if QR badge is unavailable.</p>
                    </div>

                    <form id="kiosk-pin-form" onsubmit="handlePinSubmit(event)" class="flex flex-col gap-2">
                        <div>
                            <label for="kiosk-pin-input" class="sr-only">6-Digit Employee PIN</label>
                            <input
                                id="kiosk-pin-input"
                                type="text"
                                inputmode="numeric"
                                maxlength="6"
                                pattern="\d{6}"
                                required
                                autocomplete="off"
                                placeholder="••••••"
                                oninput="this.value = this.value.replace(/\D/g, '').slice(0, 6)"
                                class="w-full px-3 py-1.5 text-center tracking-[0.35em] font-mono text-xl xl:text-2xl font-extrabold bg-softbg border-2 border-gray-300 rounded-xl text-charcoal focus:bg-white focus:outline-none focus:border-problue transition"
                            >
                        </div>

                        <!-- Compact Touch Keypad -->
                        <div class="grid grid-cols-3 gap-1.5">
                            @foreach(['1','2','3','4','5','6','7','8','9'] as $digit)
                                <button
                                    type="button"
                                    onclick="appendPinDigit('{{ $digit }}')"
                                    class="py-2 rounded-xl bg-softbg hover:bg-gray-200 active:scale-95 border border-gray-200 text-base xl:text-lg font-extrabold text-charcoal transition cursor-pointer flex items-center justify-center"
                                >
                                    {{ $digit }}
                                </button>
                            @endforeach
                            <button
                                type="button"
                                onclick="clearPinDigits()"
                                class="py-2 rounded-xl bg-red-50 hover:bg-red-100 active:scale-95 border border-red-200 text-xs font-bold uppercase tracking-wider text-alertred transition cursor-pointer flex items-center justify-center"
                            >
                                Clear
                            </button>
                            <button
                                type="button"
                                onclick="appendPinDigit('0')"
                                class="py-2 rounded-xl bg-softbg hover:bg-gray-200 active:scale-95 border border-gray-200 text-base xl:text-lg font-extrabold text-charcoal transition cursor-pointer flex items-center justify-center"
                            >
                                0
                            </button>
                            <button
                                type="button"
                                onclick="backspacePinDigit()"
                                aria-label="Backspace"
                                class="py-2 rounded-xl bg-gray-100 hover:bg-gray-200 active:scale-95 border border-gray-200 text-sm font-bold text-charcoal transition cursor-pointer flex items-center justify-center"
                            >
                                ⌫
                            </button>
                        </div>

                        <button
                            type="submit"
                            id="kiosk-pin-submit"
                            class="w-full py-2.5 bg-problue hover:bg-blue-700 text-white text-sm font-extrabold rounded-xl shadow-xs transition cursor-pointer"
                        >
                            Record Attendance via PIN
                        </button>
                    </form>
                </section>
            </div>

            <!-- RIGHT PANEL: READ-ONLY TODAY'S RECENT SCANS FEED -->
            <section id="kiosk-panel-logs" class="hidden lg:flex lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden flex-col min-h-0">
                <div class="px-4 py-3 sm:px-5 border-b border-gray-200 flex items-center justify-between gap-3 shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm sm:text-base font-bold text-charcoal">Today's Recent Scans</h2>
                            <span id="kiosk-logs-count" class="px-2 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-bold">
                                {{ $recentLogs->count() }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 truncate">Live confirmation log &bull; 1st scan records Time In, 2nd scan records Time Out.</p>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-softbg border border-gray-200 text-xs font-semibold text-gray-600 shrink-0">
                        <span class="w-2 h-2 rounded-full bg-success"></span>
                        Auto-Updating
                    </span>
                </div>

                <!-- Internally Scrollable Recent Scans Table -->
                <div class="flex-1 min-h-0 overflow-y-auto overflow-x-auto flex flex-col">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 z-10 bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-500 font-bold">
                            <tr>
                                <th class="px-4 sm:px-5 py-3 text-left">Employee</th>
                                <th class="px-4 sm:px-5 py-3 text-center">Time In</th>
                                <th class="px-4 sm:px-5 py-3 text-center">Time Out</th>
                                <th class="px-4 sm:px-5 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody id="kiosk-logs-tbody" class="divide-y divide-gray-100 text-sm text-charcoal">
                            @foreach($recentLogs as $log)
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
                                <tr data-attendance-id="{{ $log->id }}" class="hover:bg-softbg/60 transition">
                                    <td class="px-4 sm:px-5 py-3 text-left">
                                        <div class="flex items-center gap-2">
                                            <p class="font-bold text-xs sm:text-sm text-charcoal">{{ $log->employee?->full_name ?? 'Employee' }}</p>
                                            <span class="px-1.5 py-0.5 rounded bg-gray-100 text-xs font-bold uppercase text-gray-500">
                                                {{ $log->method ?? 'qr' }}
                                            </span>
                                        </div>
                                        @if($log->employee?->position)
                                            <p class="text-xs text-gray-500">{{ $log->employee->position }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 font-mono text-xs sm:text-sm font-semibold whitespace-nowrap text-center">
                                        {{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('g:i A') : '—' }}
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 text-xs sm:text-sm whitespace-nowrap text-center">
                                        @if($log->time_out)
                                            <span class="font-mono font-semibold">
                                                {{ \Carbon\Carbon::parse($log->time_out)->format('g:i A') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-forest">
                                                <span class="w-2 h-2 rounded-full bg-forest animate-pulse"></span>
                                                On duty
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 sm:px-5 py-3 whitespace-nowrap text-center">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold uppercase {{ $badgeClass }}">
                                            {{ $badgeLabel }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if($recentLogs->isEmpty())
                        <div id="kiosk-logs-empty" class="flex-1 flex flex-col items-center justify-center p-8 text-center">
                            <div class="w-12 h-12 rounded-2xl bg-softbg border border-gray-200 text-gray-400 flex items-center justify-center mb-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <p class="text-sm font-bold text-charcoal">No attendance scans yet today</p>
                            <p class="text-xs text-gray-500 mt-1 max-w-xs">
                                Scan a QR badge or enter a 6-digit PIN to record Time In or Time Out.
                            </p>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </main>

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        const logEndpoint = @json(route('admin.attendance.log'));
        const csrfToken   = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let kioskScanner  = null;
        let isScanning    = false;
        let isSubmitting  = false;
        let bannerTimeout = null;
        let resizeTimer   = null;

        function switchMobileKioskTab(tab) {
            const termPanel = document.getElementById('kiosk-panel-terminal');
            const logsPanel = document.getElementById('kiosk-panel-logs');
            const termBtn   = document.getElementById('mobile-tab-terminal');
            const logsBtn   = document.getElementById('mobile-tab-logs');

            if (tab === 'logs') {
                termPanel.classList.add('hidden');
                termPanel.classList.remove('flex');
                logsPanel.classList.remove('hidden');
                logsPanel.classList.add('flex');

                logsBtn.classList.add('bg-forest', 'text-white', 'shadow-2xs');
                logsBtn.classList.remove('text-gray-600');
                termBtn.classList.remove('bg-forest', 'text-white', 'shadow-2xs');
                termBtn.classList.add('text-gray-600');
            } else {
                logsPanel.classList.add('hidden');
                logsPanel.classList.remove('flex');
                termPanel.classList.remove('hidden');
                termPanel.classList.add('flex');

                termBtn.classList.add('bg-forest', 'text-white', 'shadow-2xs');
                termBtn.classList.remove('text-gray-600');
                logsBtn.classList.remove('bg-forest', 'text-white', 'shadow-2xs');
                logsBtn.classList.add('text-gray-600');
                startKioskScanner();
            }
        }

        function updateKioskClock() {
            const el = document.getElementById('kiosk-clock');
            if (!el) return;
            el.textContent = new Date().toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            });
        }
        setInterval(updateKioskClock, 1000);
        updateKioskClock();

        function toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                document.exitFullscreen().catch(() => {});
            }
        }

        function appendPinDigit(digit) {
            const input = document.getElementById('kiosk-pin-input');
            if (input.value.length < 6) {
                input.value += digit;
            }
        }

        function clearPinDigits() {
            const input = document.getElementById('kiosk-pin-input');
            input.value = '';
            input.focus();
        }

        function backspacePinDigit() {
            const input = document.getElementById('kiosk-pin-input');
            input.value = input.value.slice(0, -1);
        }

        function playTone(isSuccess) {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.type = isSuccess ? 'sine' : 'sawtooth';
                osc.frequency.setValueAtTime(isSuccess ? 880 : 240, ctx.currentTime);
                gain.gain.setValueAtTime(0.15, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + (isSuccess ? 0.25 : 0.4));
                osc.start();
                osc.stop(ctx.currentTime + (isSuccess ? 0.25 : 0.4));
            } catch (e) {}
        }

        function showBanner(success, message) {
            const banner  = document.getElementById('kiosk-banner');
            const titleEl = document.getElementById('kiosk-banner-title');
            const msgEl   = document.getElementById('kiosk-banner-message');
            const iconEl  = document.getElementById('kiosk-banner-icon');

            banner.classList.remove('hidden', 'bg-success', 'bg-alertred', 'text-white');
            banner.classList.add(success ? 'bg-success' : 'bg-alertred', 'text-white');

            titleEl.textContent = success ? 'Attendance Recorded' : 'Scan Rejected';
            msgEl.textContent   = message;
            iconEl.innerHTML    = success
                ? '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>'
                : '<svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/></svg>';

            playTone(success);

            if (bannerTimeout) clearTimeout(bannerTimeout);
            bannerTimeout = setTimeout(hideBanner, 6000);
        }

        function hideBanner() {
            document.getElementById('kiosk-banner').classList.add('hidden');
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatTime12(val) {
            if (!val) return '—';
            const normalized = (typeof val === 'string' && val.includes(' ') && !val.includes('T'))
                ? val.replace(' ', 'T')
                : val;
            const d = new Date(normalized);
            if (isNaN(d.getTime())) return escapeHtml(val);
            return d.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true
            });
        }

        function upsertRecentLogRow(att) {
            if (!att || !att.id) return;

            const tbody   = document.getElementById('kiosk-logs-tbody');
            const emptyEl = document.getElementById('kiosk-logs-empty');
            if (emptyEl) emptyEl.remove();

            const st = String(att.status || 'present').toLowerCase();
            let badgeClass = 'bg-success/15 text-forest';
            if (st === 'late' || st === 'absent') badgeClass = 'bg-alertred/15 text-alertred';
            else if (st === 'undertime') badgeClass = 'bg-warning/25 text-amber-800';
            else if (st === 'unscheduled') badgeClass = 'bg-problue/15 text-problue';

            const badgeLabel = st === 'present'
                ? 'Present'
                : (st === 'unscheduled' ? 'Unscheduled' : st.charAt(0).toUpperCase() + st.slice(1));

            const empName  = escapeHtml(att.employee?.full_name || 'Employee');
            const empPos   = att.employee?.position ? `<p class="text-xs text-gray-500">${escapeHtml(att.employee.position)}</p>` : '';
            const method   = escapeHtml(att.method || 'qr');
            const timeIn   = formatTime12(att.time_in);
            const timeOutHtml = att.time_out
                ? `<span class="font-mono font-semibold">${formatTime12(att.time_out)}</span>`
                : `<span class="inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-forest"><span class="w-2 h-2 rounded-full bg-forest animate-pulse"></span>On duty</span>`;

            const rowHtml = `
                <td class="px-4 sm:px-5 py-3 text-left">
                    <div class="flex items-center gap-2">
                        <p class="font-bold text-xs sm:text-sm text-charcoal">${empName}</p>
                        <span class="px-1.5 py-0.5 rounded bg-gray-100 text-xs font-bold uppercase text-gray-500">${method}</span>
                    </div>
                    ${empPos}
                </td>
                <td class="px-4 sm:px-5 py-3 font-mono text-xs sm:text-sm font-semibold whitespace-nowrap text-center">${timeIn}</td>
                <td class="px-4 sm:px-5 py-3 text-xs sm:text-sm whitespace-nowrap text-center">${timeOutHtml}</td>
                <td class="px-4 sm:px-5 py-3 whitespace-nowrap text-center">
                    <span class="inline-block px-2.5 py-1 rounded-full text-xs font-bold uppercase ${badgeClass}">${badgeLabel}</span>
                </td>
            `;

            let existingRow = tbody.querySelector(`tr[data-attendance-id="${att.id}"]`);
            if (existingRow) {
                existingRow.innerHTML = rowHtml;
                existingRow.classList.add('bg-emerald-50/70');
                tbody.prepend(existingRow);
                setTimeout(() => existingRow.classList.remove('bg-emerald-50/70'), 2000);
            } else {
                const tr = document.createElement('tr');
                tr.setAttribute('data-attendance-id', att.id);
                tr.className = 'hover:bg-softbg/60 transition bg-emerald-50/70';
                tr.innerHTML = rowHtml;
                tbody.prepend(tr);
                setTimeout(() => tr.classList.remove('bg-emerald-50/70'), 2000);

                while (tbody.children.length > 10) {
                    tbody.removeChild(tbody.lastElementChild);
                }

                const count = tbody.children.length;
                const countEl = document.getElementById('kiosk-logs-count');
                const mobCountEl = document.getElementById('kiosk-mobile-logs-count');
                if (countEl) countEl.textContent = count;
                if (mobCountEl) mobCountEl.textContent = count;
            }
        }

        async function submitAttendanceCode(method, code) {
            if (isSubmitting) return;
            isSubmitting = true;

            const statusEl = document.getElementById('kiosk-camera-status');
            if (method === 'qr' && statusEl) {
                statusEl.textContent = 'Processing QR badge...';
            }

            try {
                const response = await fetch(logEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ method, code })
                });

                const data = await response.json();
                showBanner(Boolean(data.success), data.message || 'Response received.');

                if (data.success && data.attendance) {
                    upsertRecentLogRow(data.attendance);
                }

                if (method === 'pin') {
                    clearPinDigits();
                }
            } catch (err) {
                showBanner(false, 'Network error while recording attendance. Please try again.');
            } finally {
                setTimeout(() => {
                    isSubmitting = false;
                    if (statusEl) {
                        statusEl.textContent = isScanning
                            ? 'Camera active — ready for QR badge.'
                            : 'Camera standby.';
                    }
                }, 1500);
            }
        }

        function handlePinSubmit(event) {
            event.preventDefault();
            const pin = document.getElementById('kiosk-pin-input').value.trim();
            if (!/^\d{6}$/.test(pin)) {
                showBanner(false, 'Please enter a valid 6-digit PIN.');
                return;
            }
            submitAttendanceCode('pin', pin);
        }

        async function stopKioskScanner() {
            if (kioskScanner && isScanning) {
                try { await kioskScanner.stop(); } catch (e) {}
            }
            isScanning = false;
        }

        async function startKioskScanner() {
            const statusEl = document.getElementById('kiosk-camera-status');
            if (typeof Html5Qrcode === 'undefined') {
                if (statusEl) statusEl.textContent = 'QR library unavailable. Use 6-digit PIN.';
                return;
            }

            await stopKioskScanner();

            if (!kioskScanner) {
                kioskScanner = new Html5Qrcode('kiosk-qr-reader');
            }

            if (statusEl) statusEl.textContent = 'Starting camera...';

            const config = {
                fps: 10,
                qrbox: (viewfinderWidth, viewfinderHeight) => {
                    const minEdge = Math.min(viewfinderWidth, viewfinderHeight);
                    const size = Math.max(130, Math.floor(minEdge * 0.72));
                    return { width: size, height: size };
                }
            };

            const onScanSuccess = (decodedText) => {
                if (isSubmitting) return;
                submitAttendanceCode('qr', decodedText.trim());
            };

            try {
                await kioskScanner.start({ facingMode: 'environment' }, config, onScanSuccess, () => {});
                isScanning = true;
                if (statusEl) statusEl.textContent = 'Camera active — ready for QR badge.';
            } catch (err) {
                try {
                    const cameras = await Html5Qrcode.getCameras();
                    if (cameras && cameras.length > 0) {
                        await kioskScanner.start(cameras[0].id, config, onScanSuccess, () => {});
                        isScanning = true;
                        if (statusEl) statusEl.textContent = 'Camera active — ready for QR badge.';
                    } else if (statusEl) {
                        statusEl.textContent = 'No camera detected. Use 6-digit PIN.';
                    }
                } catch (fallbackErr) {
                    if (statusEl) statusEl.textContent = 'Camera unavailable. Use 6-digit PIN.';
                }
            }
        }

        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (isScanning) startKioskScanner();
            }, 400);
        });

        window.addEventListener('DOMContentLoaded', startKioskScanner);
    </script>
</body>
</html>