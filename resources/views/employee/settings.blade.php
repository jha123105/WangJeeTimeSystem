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

<div x-data="employeeSettings({{ \Illuminate\Support\Js::from($photoUrl) }})" class="w-full space-y-5">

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

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-alertred text-white shadow-sm space-y-1">
            <p class="font-bold text-xs uppercase tracking-wider opacity-90">Please fix the following:</p>
            <ul class="list-disc list-inside text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">

        <!-- =============================================================== -->
        <!-- LEFT COLUMN: EMPLOYEE PROFILE & ATTENDANCE CREDENTIALS          -->
        <!-- =============================================================== -->
        <div class="lg:col-span-5 bg-white rounded-2xl shadow-sm border border-gray-200 flex flex-col justify-between overflow-hidden">
            <div class="p-5 sm:p-6 space-y-5">
                <!-- Interactive Avatar & Identity Header -->
                <div class="sm:min-h-[68px] flex items-center gap-4 pb-5 border-b border-gray-100">
                    <form x-ref="photoForm" method="POST" action="{{ route('employee.photo.update') }}" enctype="multipart/form-data" class="hidden">
                        @csrf
                        <input
                            x-ref="photoInput"
                            type="file"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp"
                            @change="uploadPhoto($event)"
                        >
                    </form>

                    <button
                        type="button"
                        @click="$refs.photoInput.click()"
                        :disabled="uploadingPhoto"
                        title="Change profile photo"
                        class="group relative w-16 h-16 rounded-2xl bg-forest text-white font-extrabold text-xl flex items-center justify-center shrink-0 border border-gray-200 shadow-2xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-forest/40 disabled:opacity-70"
                    >
                        <div class="w-full h-full rounded-2xl overflow-hidden flex items-center justify-center relative">
                            <span>{{ $initials }}</span>
                            <img
                                x-show="previewUrl"
                                x-cloak
                                :src="previewUrl"
                                alt="{{ $empName }}"
                                x-on:error="previewUrl = null"
                                class="absolute inset-0 w-full h-full object-cover"
                            >
                            <div
                                :class="uploadingPhoto ? 'opacity-100' : 'opacity-0 group-hover:opacity-100'"
                                class="absolute inset-0 bg-black/40 transition flex items-center justify-center"
                            >
                                <svg x-show="!uploadingPhoto" class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/> 
                                </svg>
                                <svg x-show="uploadingPhoto" x-cloak class="w-5 h-5 text-white animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                            </div>
                        </div>

                        <!-- Corner Camera Badge -->
                        <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-white text-charcoal border border-gray-200 shadow-sm flex items-center justify-center group-hover:text-forest transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                    </button>

                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-bold text-charcoal leading-tight truncate">
                            {{ $empName }}
                        </h2>
                        <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-bold uppercase tracking-wide">
                            {{ $employee->position ?? 'Employee' }}
                        </span>
                    </div>
                </div>

                <!-- Read-Only Account & Kiosk Details -->
                <div class="space-y-3.5">
                    <!-- Login Email -->
                    <div class="p-3.5 rounded-xl bg-softbg border border-gray-200/90">
                        <span class="block text-xs font-bold uppercase tracking-wider text-gray-500">Login Email</span>
                        <span class="block text-sm font-semibold text-charcoal mt-1 break-all">{{ $user->email }}</span>
                    </div>

                    <!-- QR Code ID & 6-Digit PIN (Masked + Eye Toggles) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <!-- QR Code ID -->
                        <div class="p-3.5 rounded-xl bg-softbg border border-gray-200/90 min-w-0">
                            <span class="block text-xs font-bold uppercase tracking-wider text-gray-500">QR Code ID</span>
                            @if(!empty($employee?->qr_code))
                                <div class="flex items-center justify-between gap-2 mt-1">
                                    <span
                                        class="font-mono text-sm font-extrabold text-charcoal truncate"
                                        x-text="showQr ? {{ \Illuminate\Support\Js::from($employee->qr_code) }} : '••••••••'"
                                    >••••••••</span>
                                    <button
                                        type="button"
                                        @click="showQr = !showQr"
                                        :aria-label="showQr ? 'Hide QR code' : 'Show QR code'"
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
                                <span class="block font-mono text-sm font-bold text-charcoal mt-1">—</span>
                            @endif
                        </div>

                        <!-- 6-Digit PIN -->
                        <div class="p-3.5 rounded-xl bg-forest/5 border border-forest/20 min-w-0">
                            <span class="block text-xs font-bold uppercase tracking-wider text-forest">6-Digit PIN</span>
                            @if(!empty($employee?->pin_code))
                                <div class="flex items-center justify-between gap-2 mt-1">
                                    <span
                                        class="font-mono text-sm font-extrabold text-charcoal tracking-wider"
                                        x-text="showPin ? {{ \Illuminate\Support\Js::from($employee->pin_code) }} : '••••••'"
                                    >••••••</span>
                                    <button
                                        type="button"
                                        @click="showPin = !showPin"
                                        :aria-label="showPin ? 'Hide PIN' : 'Show PIN'"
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
                                <span class="block font-mono text-sm font-bold text-forest mt-1">—</span>
                            @endif
                        </div>
                    </div>

                    @if(!empty($employee?->date_hired))
                        <div class="p-3.5 rounded-xl bg-softbg border border-gray-200/90">
                            <span class="block text-xs font-bold uppercase tracking-wider text-gray-500">Date Hired</span>
                            <span class="block text-sm font-semibold text-charcoal mt-1">
                                {{ \Carbon\Carbon::parse($employee->date_hired)->format('F d, Y') }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>

            <div class="px-5 sm:px-6 py-4 bg-gray-50 border-t border-gray-200">
                <p class="text-xs text-gray-600 leading-relaxed">
                    Need to update your name, email, or lost QR ID card? Contact an <strong class="text-charcoal">Admin (Owner/Manager)</strong>.
                </p>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- RIGHT COLUMN: CHANGE ACCOUNT PASSWORD FORM                      -->
        <!-- =============================================================== -->
        <form method="POST" action="{{ route('employee.password.update') }}" class="lg:col-span-7 bg-white rounded-2xl shadow-sm border border-gray-200 flex flex-col justify-between overflow-hidden">
            @csrf

            <div class="p-5 sm:p-6 space-y-5">
                <!-- Password Card Header (Matched Height) -->
                <div class="sm:min-h-[68px] flex items-center justify-between gap-3 pb-5 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg font-bold text-charcoal leading-tight">Change Account Password</h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Update your login password to keep your employee portal account secure.
                        </p>
                    </div>
                </div>

                <!-- Password Inputs with Inside Eye Toggles -->
                <div class="space-y-4">
                    <!-- Current Password -->
                    <div>
                        <label for="current_password" class="block text-sm font-semibold text-charcoal mb-1.5">
                            Current Password
                        </label>
                        <div class="relative">
                            <input
                                id="current_password"
                                :type="showCurrent ? 'text' : 'password'"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                placeholder="Enter current password"
                                class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                            >
                            <button
                                type="button"
                                @click="showCurrent = !showCurrent"
                                :aria-label="showCurrent ? 'Hide current password' : 'Show current password'"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                            >
                                <svg x-show="!showCurrent" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/> 
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg x-show="showCurrent" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- New Password -->
                        <div>
                            <label for="password" class="block text-sm font-semibold text-charcoal mb-1.5">
                                New Password
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    :type="showNew ? 'text' : 'password'"
                                    name="password"
                                    required
                                    minlength="6"
                                    autocomplete="new-password"
                                    placeholder="Min. 6 characters"
                                    class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                                >
                                <button
                                    type="button"
                                    @click="showNew = !showNew"
                                    :aria-label="showNew ? 'Hide new password' : 'Show new password'"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                                >
                                    <svg x-show="!showNew" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="showNew" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <label for="password_confirmation" class="block text-sm font-semibold text-charcoal mb-1.5">
                                Confirm New Password
                            </label>
                            <div class="relative">
                                <input
                                    id="password_confirmation"
                                    :type="showConfirm ? 'text' : 'password'"
                                    name="password_confirmation"
                                    required
                                    minlength="6"
                                    autocomplete="new-password"
                                    placeholder="Re-enter password"
                                    class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest focus:ring-2 focus:ring-forest/20 transition"
                                >
                                <button
                                    type="button"
                                    @click="showConfirm = !showConfirm"
                                    :aria-label="showConfirm ? 'Hide confirm password' : 'Show confirm password'"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                                >
                                    <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password Security Guidelines (Fills Card Evenly) -->
                    <div class="p-4 rounded-xl bg-softbg border border-gray-200/90 space-y-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Password Guidelines</p>
                        <ul class="text-xs text-gray-600 space-y-1.5">
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-forest shrink-0"></span>
                                <span>Must be at least <strong class="text-charcoal">6 characters</strong> long.</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-forest shrink-0"></span>
                                <span>Keep your 6-digit Kiosk PIN and portal password private from coworkers.</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-forest shrink-0"></span>
                                <span>If you ever get locked out, use <strong class="text-charcoal">Forgot Password</strong> on the login screen.</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="px-5 sm:px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end">
                <button
                    type="submit"
                    class="w-full sm:w-auto px-6 py-2.5 bg-forest hover:bg-forest-dark text-white text-sm font-semibold rounded-xl shadow-xs transition cursor-pointer"
                >
                    Save New Password
                </button>
            </div>
        </form>

    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
    function employeeSettings(initialPhoto = null) {
        return {
            previewUrl: initialPhoto,
            uploadingPhoto: false,
            showQr: false,
            showPin: false,
            showCurrent: false,
            showNew: false,
            showConfirm: false,
            uploadPhoto(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.previewUrl = URL.createObjectURL(file);
                this.uploadingPhoto = true;
                this.$refs.photoForm.submit();
            }
        };
    }
</script>
@endsection
