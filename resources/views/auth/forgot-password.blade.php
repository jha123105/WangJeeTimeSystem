<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — WangjeeTime | Wangjee Agribiotech</title>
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
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-lg font-extrabold text-charcoal leading-tight">Forgot Password</h1>
                <p class="text-xs text-gray-500 mt-0.5">WangjeeTime &bull; Account Recovery</p>
            </div>
        </div>

        <p class="text-xs sm:text-sm text-gray-600 leading-relaxed">
            Enter the email address registered to your Admin or Employee account and we will send you a password reset link.
        </p>

        @if(session('status'))
            <div class="p-3.5 rounded-xl bg-success/15 border border-success/30 text-forest text-xs sm:text-sm font-semibold">
                {{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-alertred/10 border border-alertred/30 text-alertred text-xs sm:text-sm font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-bold text-charcoal mb-1.5">
                    Registered Email Address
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

            <button
                type="submit"
                class="w-full py-3 px-4 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
            >
                Send Password Reset Link
            </button>
        </form>

        <div class="pt-2 border-t border-gray-100 text-center">
            <a href="{{ route('login') }}" class="text-xs font-semibold text-problue hover:underline">
                &larr; Back to Sign In
            </a>
        </div>
    </div>

</body>
</html>
