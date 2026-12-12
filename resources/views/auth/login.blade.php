<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — WangjeeTime | Wangjee Agribiotech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#166534',
                        'forest-dark': '#14532d',
                        leaf: '#16a34a',
                        soil: '#78350f',
                        problue: '#1d4ed8',
                        softbg: '#f3f4f6',
                        charcoal: '#1f2937',
                        alertred: '#dc2626',
                        success: '#16a34a',
                    }
                }
            }
        }
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js');
        }
    </script>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#166534">
    <style>
        .bg-sage-canvas {
            background-color: #eef5f0;
            background-image:
                radial-gradient(at 12% 10%, rgba(22, 163, 74, 0.14) 0px, transparent 52%),
                radial-gradient(at 88% 92%, rgba(120, 53, 15, 0.10) 0px, transparent 52%),
                linear-gradient(160deg, #ecfdf5 0%, #f0f4f1 55%, #e7ede9 100%);
        }
        .bg-sage-dots {
            background-image: radial-gradient(rgba(22, 101, 52, 0.11) 1px, transparent 1px);
            background-size: 22px 22px;
        }
    </style>
    <link rel="icon" type="image/svg+xml" href="{{ asset('wja-icon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icon-192.png') }}">
</head>
<body class="bg-sage-canvas text-charcoal min-h-screen flex items-center justify-center p-4 sm:p-6 relative overflow-x-hidden">

    <!-- BOTANICAL SAGE BACKGROUND LAYER -->
    <div aria-hidden="true" class="fixed inset-0 pointer-events-none overflow-hidden z-0">
        <div class="absolute inset-0 bg-sage-dots opacity-80"></div>

        <!-- Top-Right Leaf Watermark -->
        <svg class="absolute -top-10 -right-12 w-64 h-64 sm:w-80 sm:h-80 text-forest/[0.08] rotate-12" viewBox="0 0 200 200" fill="currentColor">
            <path d="M170 25C110 25 55 62 35 125C28 147 26 168 28 182C42 184 63 182 85 175C148 155 185 100 185 40C185 31 179 25 170 25ZM56 154C78 122 112 92 152 68C118 98 88 130 66 162L56 154Z"/>
        </svg>

        <!-- Bottom-Left Sprout Watermark -->
        <svg class="absolute -bottom-12 -left-12 w-64 h-64 sm:w-80 sm:h-80 text-emerald-800/[0.08] -rotate-12" viewBox="0 0 200 200" fill="currentColor">
            <path d="M100 180V115C100 78 72 48 32 48C32 88 60 116 96 118V180H100Z"/>
            <path d="M100 135C100 100 128 72 168 72C168 112 140 140 104 142L100 135Z"/>
        </svg>
    </div>

    <!-- BOTANICAL SAGE BACKGROUND LAYER -->
    <div aria-hidden="true" class="fixed inset-0 pointer-events-none overflow-hidden z-0">
        <div class="absolute inset-0 bg-sage-dots opacity-80"></div>

        <!-- Top-Right Leaf Watermark -->
        <svg class="absolute -top-10 -right-12 w-64 h-64 sm:w-80 sm:h-80 text-forest/[0.08] rotate-12" viewBox="0 0 200 200" fill="currentColor">
            <path d="M170 25C110 25 55 62 35 125C28 147 26 168 28 182C42 184 63 182 85 175C148 155 185 100 185 40C185 31 179 25 170 25ZM56 154C78 122 112 92 152 68C118 98 88 130 66 162L56 154Z"/>
        </svg>

        <!-- Bottom-Left Sprout Watermark -->
        <svg class="absolute -bottom-12 -left-12 w-64 h-64 sm:w-80 sm:h-80 text-emerald-800/[0.08] -rotate-12" viewBox="0 0 200 200" fill="currentColor">
            <path d="M100 180V115C100 78 72 48 32 48C32 88 60 116 96 118V180H100Z"/>
            <path d="M100 135C100 100 128 72 168 72C168 112 140 140 104 142L100 135Z"/>
        </svg>
    </div>
        <!-- Desktop Soft Ambient Glows -->
        <div class="hidden lg:block absolute -top-28 -left-28 w-96 h-96 rounded-full bg-forest/10 blur-3xl"></div>
        <div class="hidden lg:block absolute -bottom-28 -right-28 w-96 h-96 rounded-full bg-amber-500/10 blur-3xl"></div>
    </div>

    <!-- MAIN SPLIT CONTAINER -->
    <div class="relative z-10 w-full max-w-4xl bg-white rounded-3xl shadow-xl border border-gray-200 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

        <!-- =============================================================== -->
        <!-- LEFT BRANDING PANEL (Desktop & Tablet)                          -->
        <!-- =============================================================== -->
        <div class="hidden lg:flex lg:col-span-5 bg-gradient-to-br from-forest-dark via-forest to-emerald-800 text-white p-7 flex-col justify-between relative overflow-hidden">
            <div class="absolute -top-16 -right-16 w-56 h-56 rounded-full bg-white/5 pointer-events-none"></div>
            <div class="absolute -bottom-20 -left-16 w-64 h-64 rounded-full bg-amber-400/10 pointer-events-none"></div>

            <!-- Top Logo & Official System Title -->
            <div class="relative z-10 space-y-4">
                <div class="inline-flex items-center gap-3 bg-white/10 backdrop-blur-xs border border-white/15 rounded-2xl p-2.5 pr-4">
                    <div class="w-12 h-12 rounded-xl bg-white flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-9 h-9" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                    <div>
                        <span class="font-extrabold text-lg tracking-tight block leading-none">WangjeeTime</span>
                        <span class="text-[10px] text-emerald-200 font-semibold tracking-wider uppercase block mt-1">
                            Wangjee Agribiotech
                        </span>
                    </div>
                </div>

                <h1 class="text-2xl font-extrabold leading-snug text-white">
                    Attendance &amp; Shift Management Portal
                </h1>
            </div>

            <!-- Core System Features -->
            <div class="relative z-10 my-4 space-y-2">
                <div class="flex items-center gap-3 bg-white/10 border border-white/15 rounded-xl px-3 py-2">
                    <div class="w-7 h-7 rounded-lg bg-emerald-400/20 text-emerald-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 7h3v3H7V7zm7 0h3v3h-3V7zM7 14h3v3H7v-3zm7 3h3m-3-3h1m2 0v3"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-white leading-tight">QR Code Attendance</p>
                        <p class="text-[11px] text-emerald-100/80 truncate">Clock-in and clock-out via QR scan</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 bg-white/10 border border-white/15 rounded-xl px-3 py-2">
                    <div class="w-7 h-7 rounded-lg bg-emerald-400/20 text-emerald-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-white leading-tight">Shift &amp; Schedule Management</p>
                        <p class="text-[11px] text-emerald-100/80 truncate">Employee shift assignments and grace periods</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 bg-white/10 border border-white/15 rounded-xl px-3 py-2">
                    <div class="w-7 h-7 rounded-lg bg-emerald-400/20 text-emerald-200 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-white leading-tight">Attendance &amp; Absence Reports</p>
                        <p class="text-[11px] text-emerald-100/80 truncate">Daily logs for on-time, late, and absent status</p>
                    </div>
                </div>
            </div>

            <!-- Organization & Location Footer -->
            <div class="relative z-10 pt-3.5 border-t border-white/15 text-[11px] text-emerald-200/85 space-y-0.5">
                <p class="font-bold text-white">Wangjee Agribiotech</p>
                <p class="text-emerald-200/75">Baguio District, Davao City</p>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- RIGHT LOGIN FORM PANEL                                          -->
        <!-- =============================================================== -->
        <div class="lg:col-span-7 flex flex-col justify-center">

            <!-- Mobile Branding Banner (mirrors Desktop Left Panel) -->
            <div class="lg:hidden bg-gradient-to-br from-forest-dark via-forest to-emerald-800 text-white px-6 py-5 relative overflow-hidden">
                <div class="absolute -top-10 -right-10 w-36 h-36 rounded-full bg-white/5 pointer-events-none"></div>
                <div class="absolute -bottom-12 -left-8 w-32 h-32 rounded-full bg-amber-400/10 pointer-events-none"></div>

                <div class="relative z-10 flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-xl bg-white flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-9 h-9" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                    <div>
                        <span class="font-extrabold text-lg tracking-tight block leading-none">WangjeeTime</span>
                        <span class="text-[11px] text-emerald-200 font-semibold uppercase tracking-wider block mt-1">
                            Wangjee Agribiotech
                        </span>
                    </div>
                </div>
            </div>

            <!-- Form Body Wrapper -->
            <div class="p-6 sm:p-10">
                <div class="mb-6">
                    <h2 class="text-xl sm:text-2xl font-extrabold text-charcoal">Welcome Back</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">
                        Sign in with your Admin or Employee account to continue.
                    </p>
                </div>

                <!-- Status / Validation Alerts -->
            @if(session('status'))
                <div class="mb-4 p-3.5 rounded-xl bg-success/15 border border-success/30 text-forest text-xs sm:text-sm font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 p-3.5 rounded-xl bg-alertred text-white text-xs sm:text-sm font-semibold">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-3.5 rounded-xl bg-alertred/10 border border-alertred/30 text-alertred text-xs sm:text-sm font-semibold">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Login Form -->
            <form method="POST" action="{{ Route::has('login.post') ? route('login.post') : route('login') }}" class="space-y-4">
                @csrf

                <!-- Email -->
                <div>
                    <label for="email" class="block text-xs font-bold text-charcoal mb-1.5">
                        Email Address
                    </label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="you@wangjee.com"
                        class="w-full px-4 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                    >
                </div>

                <!-- Password with Eye Toggle & Forgot Password Link -->
                <div>
                    <label for="password" class="block text-xs font-bold text-charcoal mb-1.5">
                        Password
                    </label>

                    <div class="relative">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            class="w-full px-4 py-2.5 pr-11 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            onclick="toggleLoginPassword()"
                            aria-label="Toggle password visibility"
                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                        >
                            <svg id="eye-open-icon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg id="eye-closed-icon" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>

                    <div class="flex justify-end mt-1.5">
                        <a
                            href="{{ route('password.request') }}"
                            class="text-xs font-normal text-problue hover:underline"
                        >
                            Forgot password?
                        </a>
                    </div>
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="remember"
                            class="w-4 h-4 rounded border-gray-300 text-forest focus:ring-forest"
                        >
                        <span class="text-xs text-gray-600 font-medium">Keep me signed in on this device</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full py-3 px-4 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-sm transition cursor-pointer flex items-center justify-center gap-2"
                    >
                        <span>Sign In to WangjeeTime</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </form>

            <p class="mt-6 text-center text-[11px] text-gray-400">
                &copy; {{ date('Y') }} Wangjee Agribiotech &bull; WangjeeTime Attendance System
            </p>
            </div>
        </div>

    </div>

    <script>
        function toggleLoginPassword() {
            const input     = document.getElementById('password');
            const eyeOpen   = document.getElementById('eye-open-icon');
            const eyeClosed = document.getElementById('eye-closed-icon');
            if (input.type === 'password') {
                input.type = 'text';
                eyeOpen.classList.add('hidden');
                eyeClosed.classList.remove('hidden');
            } else {
                input.type = 'password';
                eyeOpen.classList.remove('hidden');
                eyeClosed.classList.add('hidden');
            }
        }
    </script>

</body>
</html>
