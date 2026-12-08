@extends('layouts.employee')

@section('title', 'Account Settings')
@section('page-title', 'Account Settings')

@section('content')
@php
    $employee = $employee ?? \App\Models\Employee::where('user_id', auth()->id())->first();
    $user     = $user ?? auth()->user();

    $empName   = $employee->full_name ?? $user->name;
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

<div x-data="employeeSettings()" class="w-full max-w-4xl mx-auto space-y-4 sm:space-y-5">

    <!-- Flash Banners -->
    @if(session('success'))
        <div class="p-3.5 sm:p-4 rounded-2xl bg-success text-white shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <span class="font-semibold text-xs sm:text-sm">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-3.5 sm:p-4 rounded-2xl bg-alertred text-white shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.4 12.82A2 2 0 004.62 19.5h14.76a2 2 0 001.73-2.82l-7.4-12.82a2 2 0 00-3.42 0z"/>
            </svg>
            <span class="font-semibold text-xs sm:text-sm">{{ session('error') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6">

        <!-- =============================================================== -->
        <!-- LEFT COLUMN: READ-ONLY EMPLOYEE PROFILE & ATTENDANCE ID         -->
        <!-- =============================================================== -->
        <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-6 flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-center gap-3.5 border-b border-gray-100 pb-4">
                    <div class="relative w-14 h-14 rounded-2xl bg-forest text-white flex items-center justify-center font-extrabold text-lg shrink-0 overflow-hidden border border-gray-200 shadow-2xs">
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
                        <h2 class="text-base font-extrabold text-charcoal truncate leading-snug">
                            {{ $empName }}
                        </h2>
                        <p class="text-xs font-medium text-gray-500 truncate mt-0.5">
                            {{ $employee->position ?? 'Employee' }}
                        </p>
                    </div>
                </div>

                <div class="space-y-2.5 text-xs">
                    <!-- Login Email -->
                    <div class="p-3 rounded-xl bg-softbg border border-gray-200/90">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Login Email</span>
                        <span class="block font-semibold text-charcoal mt-0.5 break-all">{{ $user->email }}</span>
                    </div>

                    <!-- QR Code ID & 6-Digit PIN (Hidden by Default + Eye Toggles) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <!-- QR Code ID -->
                        <div class="p-3 rounded-xl bg-softbg border border-gray-200/90 min-w-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">QR Code ID</span>
                            @if(!empty($employee?->qr_code))
                                <div class="flex items-center justify-between gap-1.5 mt-0.5">
                                    <span
                                        class="font-mono text-xs font-extrabold text-charcoal truncate"
                                        x-text="showQr ? {{ \Illuminate\Support\Js::from($employee->qr_code) }} : '••••••••'"
                                    >••••••••</span>
                                    <button
                                        type="button"
                                        @click="showQr = !showQr"
                                        :aria-label="showQr ? 'Hide QR code' : 'Show QR code'"
                                        :title="showQr ? 'Hide QR code' : 'Show QR code'"
                                        class="p-1 -mr-1 rounded-md text-gray-400 hover:text-charcoal hover:bg-gray-200/70 transition cursor-pointer shrink-0"
                                    >
                                        <svg x-show="!showQr" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="showQr" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                            @else
                                <span class="block font-mono font-bold text-charcoal mt-0.5">—</span>
                            @endif
                        </div>

                        <!-- 6-Digit PIN -->
                        <div class="p-3 rounded-xl bg-forest/5 border border-forest/20 min-w-0">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-forest">6-Digit PIN</span>
                            @if(!empty($employee?->pin_code))
                                <div class="flex items-center justify-between gap-1.5 mt-0.5">
                                    <span
                                        class="font-mono text-xs font-extrabold text-charcoal tracking-wider"
                                        x-text="showPin ? {{ \Illuminate\Support\Js::from($employee->pin_code) }} : '••••••'"
                                    >••••••</span>
                                    <button
                                        type="button"
                                        @click="showPin = !showPin"
                                        :aria-label="showPin ? 'Hide PIN' : 'Show PIN'"
                                        :title="showPin ? 'Hide PIN' : 'Show PIN'"
                                        class="p-1 -mr-1 rounded-md text-forest/75 hover:text-forest hover:bg-forest/10 transition cursor-pointer shrink-0"
                                    >
                                        <svg x-show="!showPin" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <svg x-show="showPin" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                            @else
                                <span class="block font-mono font-bold text-forest mt-0.5">—</span>
                            @endif
                        </div>
                    </div>

                    @if(!empty($employee?->date_hired))
                        <div class="p-3 rounded-xl bg-softbg border border-gray-200/90">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Date Hired</span>
                            <span class="block font-semibold text-charcoal mt-0.5">
                                {{ \Carbon\Carbon::parse($employee->date_hired)->format('F d, Y') }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <p class="text-[11px] text-gray-400 leading-relaxed pt-3 border-t border-gray-100">
                Need to update your name, email, or lost QR ID card? Please contact an <strong>Admin (Owner/Manager)</strong>.
            </p>
        </div>

        <!-- =============================================================== -->
        <!-- RIGHT COLUMN: CHANGE ACCOUNT PASSWORD FORM                      -->
        <!-- =============================================================== -->
        <div class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-6 space-y-5">
            <div class="border-b border-gray-100 pb-4">
                <h2 class="text-base font-bold text-charcoal">Change Account Password</h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Choose a password of at least 6 characters to keep your portal account secure.
                </p>
            </div>

            @if($errors->any())
                <div class="p-3.5 rounded-xl bg-alertred/10 border border-alertred/30 text-alertred text-xs font-semibold">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('employee.password.update') }}" class="space-y-4">
                @csrf

                <!-- Current Password -->
                <div>
                    <label for="current_password" class="block text-xs font-bold text-charcoal mb-1.5">
                        Current Password *
                    </label>
                    <div class="relative">
                        <input
                            id="current_password"
                            :type="showCurrent ? 'text' : 'password'"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            placeholder="Enter your current password"
                            class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            @click="showCurrent = !showCurrent"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="showCurrent ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <!-- New Password -->
                <div>
                    <label for="password" class="block text-xs font-bold text-charcoal mb-1.5">
                        New Password *
                    </label>
                    <div class="relative">
                        <input
                            id="password"
                            :type="showNew ? 'text' : 'password'"
                            name="password"
                            required
                            minlength="6"
                            autocomplete="new-password"
                            placeholder="Minimum 6 characters"
                            class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            @click="showNew = !showNew"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="showNew ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <!-- Confirm New Password -->
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-charcoal mb-1.5">
                        Confirm New Password *
                    </label>
                    <div class="relative">
                        <input
                            id="password_confirmation"
                            :type="showConfirm ? 'text' : 'password'"
                            name="password_confirmation"
                            required
                            minlength="6"
                            autocomplete="new-password"
                            placeholder="Re-enter your new password"
                            class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                        >
                        <button
                            type="button"
                            @click="showConfirm = !showConfirm"
                            class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-gray-500 hover:text-charcoal cursor-pointer"
                            x-text="showConfirm ? 'Hide' : 'Show'"
                        ></button>
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button
                        type="submit"
                        class="w-full sm:w-auto px-6 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm transition cursor-pointer"
                    >
                        Save New Password
                    </button>
                </div>
            </form>
        </div>

    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
    function employeeSettings() {
        return {
            showQr: false,
            showPin: false,
            showCurrent: false,
            showNew: false,
            showConfirm: false,
        };
    }
</script>
@endsection
