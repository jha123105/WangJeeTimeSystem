<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password — WangjeeTime | Wangjee Agribiotech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: '#166534',
                        'forest-dark': '#14532d',
                        leaf: '#16a34a',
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
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#2E7D32">
    <link rel="icon" type="image/svg+xml" href="{{ asset('wja-icon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icon-192.png') }}">
</head>
<body class="bg-softbg text-charcoal min-h-screen flex items-center justify-center p-4 sm:p-6">

    <div class="w-full max-w-md bg-white rounded-3xl shadow-xl border border-gray-200 p-6 sm:p-8 space-y-5">

        <!-- Header -->
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100">
            <div class="w-11 h-11 rounded-xl bg-forest/10 border border-forest/20 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6 text-forest" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-extrabold text-charcoal leading-tight">Create New Password</h1>
                <p class="text-xs text-gray-500 mt-0.5">WangjeeTime &bull; Account Recovery</p>
            </div>
        </div>

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-alertred/10 border border-alertred/30 text-alertred text-xs sm:text-sm font-semibold">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <!-- Email -->
            <div>
                <label for="email" class="block text-xs font-bold text-charcoal mb-1.5">
                    Email Address
                </label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email', $email) }}"
                    required
                    autocomplete="email"
                    class="w-full px-4 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                >
            </div>

            <!-- New Password -->
            <div>
                <label for="password" class="block text-xs font-bold text-charcoal mb-1.5">
                    New Password
                </label>
                <div class="relative">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        minlength="6"
                        autofocus
                        autocomplete="new-password"
                        placeholder="Minimum 6 characters"
                        class="w-full px-4 py-2.5 pr-11 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                    >
                    <button
                        type="button"
                        onclick="toggleResetField('password', 'eye-new-open', 'eye-new-closed')"
                        aria-label="Toggle new password visibility"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                    >
                        <svg id="eye-new-open" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg id="eye-new-closed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-charcoal mb-1.5">
                    Confirm New Password
                </label>
                <div class="relative">
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        minlength="6"
                        autocomplete="new-password"
                        placeholder="Re-enter new password"
                        class="w-full px-4 py-2.5 pr-11 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                    >
                    <button
                        type="button"
                        onclick="toggleResetField('password_confirmation', 'eye-conf-open', 'eye-conf-closed')"
                        aria-label="Toggle confirm password visibility"
                        class="absolute inset-y-0 right-0 px-3.5 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                    >
                        <svg id="eye-conf-open" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg id="eye-conf-closed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button
                type="submit"
                class="w-full py-3 px-4 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
            >
                Reset Password
            </button>
        </form>

        <div class="pt-2 border-t border-gray-100 text-center">
            <a href="{{ route('login') }}" class="text-xs font-semibold text-problue hover:underline">
                &larr; Back to Sign In
            </a>
        </div>
    </div>

    <script>
        function toggleResetField(inputId, openId, closedId) {
            const input  = document.getElementById(inputId);
            const open   = document.getElementById(openId);
            const closed = document.getElementById(closedId);
            if (input.type === 'password') {
                input.type = 'text';
                open.classList.add('hidden');
                closed.classList.remove('hidden');
            } else {
                input.type = 'password';
                open.classList.remove('hidden');
                closed.classList.add('hidden');
            }
        }
    </script>

</body>
</html>
