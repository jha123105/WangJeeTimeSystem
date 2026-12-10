@extends('layouts.app')

@section('title', 'Settings')
@section('page-title', 'System Settings & Data Management')

@section('content')
@php
    $admins         = $admins ?? \App\Models\User::where('role', 'admin')->orderBy('id')->get();
    $adminCount     = $adminCount ?? $admins->count();
    $archivedAdmins = $archivedAdmins ?? \App\Models\User::onlyTrashed()->where('role', 'admin')->orderByDesc('deleted_at')->get();
    $backups        = $backups ?? [];
    $activeTab      = in_array($activeTab ?? 'general', ['general', 'profile', 'admins', 'backup'], true)
        ? $activeTab
        : 'general';

    $companyName  = old('company_name', $settings['company_name'] ?? (\App\Models\Setting::getValue('company_name', 'Wangjee Agribiotech') ?? 'Wangjee Agribiotech'));
    $gracePeriod  = old('grace_period_minutes', $settings['grace_period_minutes'] ?? (\App\Models\Setting::getValue('grace_period_minutes', 15) ?? 15));
    $scanCooldown = old('scan_cooldown_seconds', $settings['scan_cooldown_seconds'] ?? (\App\Models\Setting::getValue('scan_cooldown_seconds', 60) ?? 60));
    $timezone     = old('timezone', $settings['timezone'] ?? (\App\Models\Setting::getValue('timezone', config('app.timezone', 'Asia/Manila')) ?? 'Asia/Manila'));

    $storeAdminUrl = \Illuminate\Support\Facades\Route::has('admin.settings.admins.store')
        ? route('admin.settings.admins.store')
        : url('/admin/settings/admins');
@endphp

<div x-data="settingsManager('{{ $activeTab }}')" class="max-w-5xl mx-auto space-y-6">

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
            <ul class="list-disc list-inside text-xs sm:text-sm space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- TOP NAVIGATION TABS -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-1.5 overflow-x-auto">
        <nav class="flex sm:grid sm:grid-cols-4 items-center gap-1.5 min-w-max sm:min-w-0" aria-label="Settings sections">
            <button
                type="button"
                @click="switchTab('general')"
                :class="tab === 'general' ? 'bg-forest text-white shadow-xs' : 'text-gray-600 hover:text-charcoal hover:bg-softbg'"
                class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
                <span>Attendance & Rules</span>
            </button>

            <button
                type="button"
                @click="switchTab('profile')"
                :class="tab === 'profile' ? 'bg-forest text-white shadow-xs' : 'text-gray-600 hover:text-charcoal hover:bg-softbg'"
                class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                <span>My Account</span>
            </button>

            <button
                type="button"
                @click="switchTab('admins')"
                :class="tab === 'admins' ? 'bg-forest text-white shadow-xs' : 'text-gray-600 hover:text-charcoal hover:bg-softbg'"
                class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>Admin Accounts</span>
                <span
                    :class="tab === 'admins' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'"
                    class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                >
                    {{ $adminCount }}
                </span>
            </button>

            <button
                type="button"
                @click="switchTab('backup')"
                :class="tab === 'backup' ? 'bg-forest text-white shadow-xs' : 'text-gray-600 hover:text-charcoal hover:bg-softbg'"
                class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition flex items-center justify-center gap-2 cursor-pointer"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                </svg>
                <span>Backup & Restore</span>
                <span
                    :class="tab === 'backup' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600'"
                    class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                >
                    {{ count($backups) }}
                </span>
            </button>
        </nav>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 1: ATTENDANCE & SYSTEM RULES                                    -->
    <!-- =================================================================== -->
    <div x-show="tab === 'general'" x-cloak>
        @php
            $commonTimezones = [
                'Asia/Manila'         => 'Asia/Manila — Philippine Standard Time (UTC+08:00)',
                'Asia/Singapore'      => 'Asia/Singapore — Singapore Time (UTC+08:00)',
                'Asia/Hong_Kong'      => 'Asia/Hong_Kong — Hong Kong Time (UTC+08:00)',
                'Asia/Tokyo'          => 'Asia/Tokyo — Japan Standard Time (UTC+09:00)',
                'Asia/Seoul'          => 'Asia/Seoul — Korea Standard Time (UTC+09:00)',
                'Asia/Bangkok'        => 'Asia/Bangkok — Indochina Time (UTC+07:00)',
                'Asia/Jakarta'        => 'Asia/Jakarta — Western Indonesia Time (UTC+07:00)',
                'Australia/Sydney'    => 'Australia/Sydney — Australian Eastern Time',
                'UTC'                 => 'UTC — Coordinated Universal Time',
                'America/Los_Angeles' => 'America/Los_Angeles — Pacific Time',
                'America/New_York'    => 'America/New_York — Eastern Time',
            ];
        @endphp

        <form method="POST" action="{{ route('admin.settings.general') }}" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">

                <!-- Left Card: Organization & Regional Time -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between space-y-5">
                    <div class="space-y-5">
                        <div class="flex items-start gap-3.5 pb-4 border-b border-gray-100">
                            <div class="w-10 h-10 rounded-xl bg-forest/10 text-forest flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-charcoal">Organization & Regional Time</h3>
                                <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                                    Used on printable QR ID cards, exported reports, and terminal timestamps.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-charcoal mb-1.5">Company / Organization Name</label>
                                <input
                                    type="text"
                                    name="company_name"
                                    value="{{ $companyName }}"
                                    required
                                    maxlength="120"
                                    class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
                                >
                                <p class="text-[11px] text-gray-400 mt-1">Appears in headers and official attendance PDF exports.</p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-charcoal mb-1.5">System Timezone</label>
                                <select
                                    name="timezone"
                                    required
                                    class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
                                >
                                    @if(!array_key_exists($timezone, $commonTimezones))
                                        <option value="{{ $timezone }}" selected>{{ $timezone }}</option>
                                    @endif
                                    @foreach($commonTimezones as $tzValue => $tzLabel)
                                        <option value="{{ $tzValue }}" {{ $timezone === $tzValue ? 'selected' : '' }}>
                                            {{ $tzLabel }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-[11px] text-gray-400 mt-1">Governs shift cutoffs, Time In/Out logs, and auto-absent checks.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Card: Timekeeping & Terminal Rules -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between space-y-5">
                    <div class="space-y-5">
                        <div class="flex items-start gap-3.5 pb-4 border-b border-gray-100">
                            <div class="w-10 h-10 rounded-xl bg-problue/10 text-problue flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-charcoal">Timekeeping & Terminal Rules</h3>
                                <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                                    Controls arrival grace tolerance and duplicate-scan protection at the kiosk.
                                </p>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-charcoal mb-1.5">Default Late Grace Period</label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        name="grace_period_minutes"
                                        value="{{ $gracePeriod }}"
                                        min="0"
                                        max="120"
                                        required
                                        class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm font-semibold text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
                                    >
                                    <span class="absolute inset-y-0 right-3.5 flex items-center text-xs font-semibold text-gray-400">mins</span>
                                </div>
                                <p class="text-[11px] text-gray-400 mt-1">
                                    Arrivals within this window after shift start are still marked <span class="font-semibold text-forest">Present</span> (default: 15 mins).
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-charcoal mb-1.5">Duplicate-Scan Cooldown</label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        name="scan_cooldown_seconds"
                                        value="{{ $scanCooldown }}"
                                        min="5"
                                        max="600"
                                        required
                                        class="w-full px-3.5 py-2.5 pr-16 bg-softbg border border-gray-300 rounded-xl text-sm font-semibold text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
                                    >
                                    <span class="absolute inset-y-0 right-3.5 flex items-center text-xs font-semibold text-gray-400">secs</span>
                                </div>
                                <p class="text-[11px] text-gray-400 mt-1">
                                    Blocks accidental double QR/PIN scans within this window (allowed: 5–600s, recommended: 60s).
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Action Footer Bar -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 px-5 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2 text-xs text-gray-500">
                    <span class="w-2 h-2 rounded-full bg-forest shrink-0"></span>
                    <span>Changes take effect immediately on the next QR or 6-digit PIN scan.</span>
                </div>
                <button
                    type="submit"
                    class="w-full sm:w-auto px-6 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition cursor-pointer shrink-0"
                >
                    Save System Rules
                </button>
            </div>
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 2: MY ACCOUNT & SECURITY                                        -->
    <!-- =================================================================== -->
    <div x-show="tab === 'profile'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">

        <!-- Profile Details Card -->
        @php
            $authAdmin    = auth()->user();
            $adminName    = $authAdmin->name ?? 'Admin';
            $adminParts   = preg_split('/\s+/', trim((string) $adminName)) ?: [];
            $adminInitial = strtoupper(
                mb_substr($adminParts[0] ?? 'A', 0, 1) .
                (count($adminParts) > 1 ? mb_substr(end($adminParts), 0, 1) : '')
            );
            $adminPhotoUrl = $authAdmin->photo_url;
        @endphp
        <form
            method="POST"
            action="{{ route('admin.settings.profile') }}"
            enctype="multipart/form-data"
            x-data="{
                initialPhoto: {{ \Illuminate\Support\Js::from($adminPhotoUrl) }},
                previewUrl: {{ \Illuminate\Support\Js::from($adminPhotoUrl) }},
                hasNewFile: false,
                onFileChange(event) {
                    const file = event.target.files[0];
                    if (!file) return;
                    this.previewUrl = URL.createObjectURL(file);
                    this.hasNewFile = true;
                },
                undoPhoto() {
                    this.$refs.photoInput.value = '';
                    this.previewUrl = this.initialPhoto;
                    this.hasNewFile = false;
                }
            }"
            class="bg-white rounded-2xl shadow-sm border border-gray-200 flex flex-col justify-between overflow-hidden"
        >
            @csrf

            <div class="p-5 sm:p-6 space-y-5">
                <!-- Interactive Avatar & Identity Header -->
                <div class="sm:min-h-[64px] flex items-center gap-4 pb-5 border-b border-gray-100">
                    <input
                        x-ref="photoInput"
                        type="file"
                        name="photo"
                        accept="image/jpeg,image/png,image/webp"
                        @change="onFileChange($event)"
                        class="hidden"
                    >

                    <button
                        type="button"
                        @click="$refs.photoInput.click()"
                        title="Change profile photo"
                        class="group relative w-16 h-16 rounded-2xl bg-forest text-white font-extrabold text-lg flex items-center justify-center shrink-0 border border-gray-200 shadow-2xs cursor-pointer focus:outline-none focus:ring-2 focus:ring-problue/40"
                    >
                        <div class="w-full h-full rounded-2xl overflow-hidden flex items-center justify-center relative">
                            <span>{{ $adminInitial }}</span>
                            <img
                                x-show="previewUrl"
                                x-cloak
                                :src="previewUrl"
                                alt="{{ $adminName }}"
                                x-on:error="previewUrl = null"
                                class="absolute inset-0 w-full h-full object-cover"
                            >
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                        </div>

                        <!-- Corner Camera Badge -->
                        <span class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-white text-charcoal border border-gray-200 shadow-sm flex items-center justify-center group-hover:text-problue transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                    </button>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <h3 class="text-base font-bold text-charcoal leading-tight truncate">{{ $adminName }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full bg-problue/10 text-problue text-[11px] font-bold uppercase tracking-wide shrink-0">
                                Admin
                            </span>
                        </div>

                        <div x-show="hasNewFile" x-cloak class="mt-1">
                            <button
                                type="button"
                                @click="undoPhoto()"
                                class="text-xs font-semibold text-problue hover:underline cursor-pointer"
                            >
                                Undo photo change
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Profile Inputs -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Full Name</label>
                        <input
                            type="text"
                            name="name"
                            value="{{ old('name', auth()->user()->name) }}"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Login Email Address</label>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email', auth()->user()->email) }}"
                            required
                            class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
                        >
                    </div>
                </div>
            </div>

            <div class="px-5 sm:px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end">
                <button
                    type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition cursor-pointer"
                >
                    Update Profile
                </button>
            </div>
        </form>

        <!-- Change Password Card -->
        <form
            method="POST"
            action="{{ route('admin.settings.password') }}"
            x-data="{ showCurrent: false, showNew: false, showConfirm: false }"
            class="bg-white rounded-2xl shadow-sm border border-gray-200 flex flex-col justify-between overflow-hidden"
        >
            @csrf
            <div class="p-5 sm:p-6 space-y-5">
                <!-- Password Card Header (Matched Height) -->
                <div class="sm:min-h-[64px] flex items-center justify-between gap-3 pb-5 border-b border-gray-100">
                    <div>
                        <h3 class="text-base font-bold text-charcoal leading-tight">Change Password</h3>
                        <p class="text-xs text-gray-500 mt-1">Minimum 6 characters for your admin login.</p>
                    </div>
                </div>

                <!-- Password Inputs with Inside Eye Toggles -->
                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Current Password</label>
                        <div class="relative">
                            <input
                                :type="showCurrent ? 'text' : 'password'"
                                name="current_password"
                                required
                                autocomplete="current-password"
                                placeholder="Enter current password"
                                class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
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
                        <div>
                            <label class="block text-xs font-semibold text-charcoal mb-1.5">New Password</label>
                            <div class="relative">
                                <input
                                    :type="showNew ? 'text' : 'password'"
                                    name="password"
                                    required
                                    minlength="6"
                                    autocomplete="new-password"
                                    placeholder="Min. 6 characters"
                                    class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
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

                        <div>
                            <label class="block text-xs font-semibold text-charcoal mb-1.5">Confirm New Password</label>
                            <div class="relative">
                                <input
                                    :type="showConfirm ? 'text' : 'password'"
                                    name="password_confirmation"
                                    required
                                    minlength="6"
                                    autocomplete="new-password"
                                    placeholder="Re-enter password"
                                    class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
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
                </div>
            </div>

            <div class="px-5 sm:px-6 py-4 bg-gray-50 border-t border-gray-200 flex justify-end">
                <button
                    type="submit"
                    class="w-full sm:w-auto px-5 py-2.5 bg-charcoal hover:bg-black text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition cursor-pointer"
                >
                    Save New Password
                </button>
            </div>
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- TAB 3: ADMIN (OWNER / MANAGER) ACCOUNTS                             -->
    <!-- =================================================================== -->
    <div x-show="tab === 'admins'" x-cloak class="space-y-6">

        <!-- Active Admins Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-charcoal">Admin (Owner / Manager) Accounts</h3>
                    <p class="text-xs text-gray-500 mt-0.5">All active accounts listed here have full access to terminals, schedules, reports, and settings.</p>
                </div>
                <button
                    type="button"
                    @click="addAdminModal.open = true"
                    class="px-4 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs cursor-pointer inline-flex items-center justify-center gap-1.5 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Add Admin</span>
                </button>
            </div>

            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-gray-200">
                @foreach($admins as $adm)
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="relative w-9 h-9 rounded-full bg-problue/10 text-problue font-bold text-xs flex items-center justify-center shrink-0 overflow-hidden border border-gray-200">
                                <span>{{ strtoupper(substr($adm->name, 0, 2)) }}</span>
                                @if($adm->photo_url)
                                    <img src="{{ $adm->photo_url }}" alt="{{ $adm->name }}" onerror="this.remove()" class="absolute inset-0 w-full h-full object-cover">
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-sm text-charcoal truncate">
                                    {{ $adm->name }}
                                    @if($adm->id === auth()->id())
                                        <span class="ml-1.5 px-2 py-0.5 rounded-full bg-forest/10 text-forest text-[10px] font-bold uppercase">You</span>
                                    @endif
                                </p>
                                <p class="text-xs text-gray-500 truncate">{{ $adm->email }}</p>
                            </div>
                        </div>

                        @if($adm->id !== auth()->id())
                            <button
                                type="button"
                                @click="openArchiveAdminModal({
                                    actionUrl: '{{ route('admin.settings.admins.archive', $adm->id) }}',
                                    name: {{ \Illuminate\Support\Js::from($adm->name) }},
                                    email: {{ \Illuminate\Support\Js::from($adm->email) }}
                                })"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100 cursor-pointer shrink-0"
                            >
                                Archive
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                            <th class="px-5 py-3.5">Admin Name</th>
                            <th class="px-5 py-3.5">Login Email</th>
                            <th class="px-5 py-3.5 text-center">Role</th>
                            <th class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                        @foreach($admins as $adm)
                            <tr class="hover:bg-softbg/60 transition">
                                <td class="px-5 py-3.5 font-bold">
                                    <div class="flex items-center gap-3">
                                        <div class="relative w-8 h-8 rounded-full bg-problue/10 text-problue font-bold text-xs flex items-center justify-center shrink-0 overflow-hidden border border-gray-200">
                                            <span>{{ strtoupper(substr($adm->name, 0, 2)) }}</span>
                                            @if($adm->photo_url)
                                                <img src="{{ $adm->photo_url }}" alt="{{ $adm->name }}" onerror="this.remove()" class="absolute inset-0 w-full h-full object-cover">
                                            @endif
                                        </div>
                                        <span>{{ $adm->name }}</span>
                                        @if($adm->id === auth()->id())
                                            <span class="px-2 py-0.5 rounded-full bg-forest/10 text-forest text-[10px] font-bold uppercase">You</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-gray-600">{{ $adm->email }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full bg-problue/10 text-problue text-xs font-bold uppercase">Admin</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    @if($adm->id === auth()->id())
                                        <span class="text-xs text-gray-400">—</span>
                                    @else
                                        <button
                                            type="button"
                                            @click="openArchiveAdminModal({
                                                actionUrl: '{{ route('admin.settings.admins.archive', $adm->id) }}',
                                                name: {{ \Illuminate\Support\Js::from($adm->name) }},
                                                email: {{ \Illuminate\Support\Js::from($adm->email) }}
                                            })"
                                            class="px-3 py-1.5 rounded-lg text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 hover:bg-amber-100 transition cursor-pointer inline-flex items-center gap-1.5"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                            </svg>
                                            <span>Archive</span>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Archived Admins Card -->
        @if($archivedAdmins->isNotEmpty())
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="p-5 sm:p-6 border-b border-gray-200 flex items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-charcoal">Archived Admin Accounts</h3>
                            <span class="px-2 py-0.5 rounded-full bg-gray-100 text-gray-600 text-xs font-bold">
                                {{ $archivedAdmins->count() }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5">Portal login access is suspended. Restore access or permanently delete old records.</p>
                    </div>
                </div>

                <!-- Mobile Cards -->
                <div class="md:hidden divide-y divide-gray-200">
                    @foreach($archivedAdmins as $archAdm)
                        <div class="p-4 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-bold text-sm text-charcoal truncate">{{ $archAdm->name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $archAdm->email }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5">
                                    Archived {{ $archAdm->deleted_at ? $archAdm->deleted_at->format('M d, Y h:i A') : '—' }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <form method="POST" action="{{ route('admin.settings.admins.restore', $archAdm->id) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-forest bg-forest/10 hover:bg-forest/15 cursor-pointer">
                                        Restore
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.settings.admins.force-delete', $archAdm->id) }}" onsubmit="return confirm('PERMANENTLY delete archived admin {{ addslashes($archAdm->name) }}? This cannot be undone.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-alertred bg-alertred/10 hover:bg-alertred/15 cursor-pointer">
                                        Purge
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Desktop Table -->
                <div class="hidden md:block">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                                <th class="px-5 py-3.5">Archived Admin</th>
                                <th class="px-5 py-3.5">Login Email</th>
                                <th class="px-5 py-3.5">Date Archived</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                            @foreach($archivedAdmins as $archAdm)
                                <tr class="hover:bg-softbg/60 transition">
                                    <td class="px-5 py-3.5 font-bold text-gray-700">{{ $archAdm->name }}</td>
                                    <td class="px-5 py-3.5 text-gray-500">{{ $archAdm->email }}</td>
                                    <td class="px-5 py-3.5 text-xs text-gray-500">
                                        {{ $archAdm->deleted_at ? $archAdm->deleted_at->format('M d, Y h:i A') : '—' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right space-x-1.5">
                                        <form method="POST" action="{{ route('admin.settings.admins.restore', $archAdm->id) }}" class="inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold text-forest bg-forest/10 hover:bg-forest/15 transition cursor-pointer"
                                            >
                                                Restore
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.settings.admins.force-delete', $archAdm->id) }}" onsubmit="return confirm('PERMANENTLY delete archived admin {{ addslashes($archAdm->name) }}? This cannot be undone.');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="px-3 py-1.5 rounded-lg text-xs font-semibold text-alertred hover:bg-alertred/10 transition cursor-pointer"
                                            >
                                                Delete Forever
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

    </div>

    <!-- =================================================================== -->
    <!-- TAB 4: DATABASE BACKUP & RESTORE                                    -->
    <!-- =================================================================== -->
    <div x-show="tab === 'backup'" x-cloak class="space-y-6">

        <!-- Top Action Cards -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
            <!-- Create Snapshot Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-forest/10 text-forest flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-charcoal">Create Database Snapshot</h3>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Exports all users, employees, schedules, attendance logs, and settings into a timestamped JSON archive stored on the server.
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.settings.backup.create') }}" class="flex flex-wrap items-center gap-2.5 pt-2">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2.5 bg-forest hover:bg-forest-dark text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs cursor-pointer"
                    >
                        Save Snapshot on Server
                    </button>
                    <button
                        type="submit"
                        name="download_now"
                        value="1"
                        class="px-4 py-2.5 bg-softbg hover:bg-gray-200 border border-gray-300 text-charcoal text-xs sm:text-sm font-semibold rounded-xl cursor-pointer"
                    >
                        Save & Download JSON
                    </button>
                </form>
            </div>

            <!-- Upload & Restore Card -->
            <form
                method="POST"
                action="{{ route('admin.settings.backup.restore') }}"
                enctype="multipart/form-data"
                onsubmit="return confirm('Restore from uploaded JSON file? Current database records will be replaced.');"
                class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-6 flex flex-col justify-between gap-4"
            >
                @csrf
                <div class="space-y-2">
                    <div class="w-10 h-10 rounded-xl bg-problue/10 text-problue flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-charcoal">Restore From JSON File</h3>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Upload a previously downloaded <span class="font-mono text-charcoal">wangjeetime-backup-*.json</span> file. Your current admin account stays preserved.
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-2">
                    <input
                        type="file"
                        name="backup_file"
                        accept=".json,application/json"
                        required
                        class="flex-1 text-xs text-gray-600 bg-softbg border border-gray-300 rounded-xl p-1.5 file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-white file:text-charcoal file:shadow-2xs"
                    >
                    <button
                        type="submit"
                        class="px-4 py-2.5 bg-problue hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs cursor-pointer shrink-0"
                    >
                        Upload & Restore
                    </button>
                </div>
            </form>
        </div>

        <!-- Saved Snapshots Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">
            <div class="p-5 border-b border-gray-200">
                <h3 class="text-base font-bold text-charcoal">Saved Server Snapshots</h3>
                <p class="text-xs text-gray-500 mt-0.5">Download, restore, or delete backups stored in <span class="font-mono">storage/app/backups</span>.</p>
            </div>

            <!-- Mobile Cards -->
            <div class="md:hidden divide-y divide-gray-200">
                @forelse($backups as $backup)
                    @php
                        $fname = is_array($backup) ? ($backup['filename'] ?? '') : $backup;
                        $fsize = is_array($backup) ? ($backup['size_kb'] ?? $backup['size'] ?? '') : '';
                        $fdate = is_array($backup) ? ($backup['created_at'] ?? '') : '';
                        $fby   = is_array($backup) ? ($backup['created_by'] ?? '') : '';
                        $deleteBackupUrl = \Illuminate\Support\Facades\Route::has('admin.settings.backup.delete')
                            ? route('admin.settings.backup.delete', $fname)
                            : (\Illuminate\Support\Facades\Route::has('admin.settings.backup.destroy')
                                ? route('admin.settings.backup.destroy', $fname)
                                : url('/admin/settings/backup/' . urlencode($fname)));
                    @endphp
                    <div class="p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-bold text-charcoal truncate">{{ $fname }}</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">
                                {{ $fdate }} {{ $fsize !== '' ? '• ' . $fsize . ' KB' : '' }} {{ $fby ? '• ' . $fby : '' }}
                            </p>
                        </div>

                        <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0">
                            <button type="button" @click="open = !open" aria-label="Backup actions" class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 cursor-pointer">
                                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                       {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                            >
                                <a href="{{ route('admin.settings.backup.download', $fname) }}" class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2.5">
                                    <span>Download JSON</span>
                                </a>

                                <form method="POST" action="{{ route('admin.settings.backup.restore-saved', $fname) }}" onsubmit="return confirm('Restore database from {{ addslashes($fname) }}?');">
                                    @csrf
                                    <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer">
                                        <span>Restore Snapshot</span>
                                    </button>
                                </form>

                                <div class="my-1 border-t border-gray-100"></div>

                                <form method="POST" action="{{ $deleteBackupUrl }}" onsubmit="return confirm('Delete backup file {{ addslashes($fname) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer">
                                        <span>Delete Backup</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center text-sm text-gray-500">
                        No backup snapshots created yet.
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-visible">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-charcoal font-bold">
                            <th class="px-5 py-3.5">Snapshot File</th>
                            <th class="px-5 py-3.5">Created</th>
                            <th class="px-5 py-3.5">Created By</th>
                            <th class="px-5 py-3.5">Size</th>
                            <th class="px-5 py-3.5 text-right w-16">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                        @forelse($backups as $backup)
                            @php
                                $fname = is_array($backup) ? ($backup['filename'] ?? '') : $backup;
                                $fsize = is_array($backup) ? ($backup['size_kb'] ?? $backup['size'] ?? '') : '';
                                $fdate = is_array($backup) ? ($backup['created_at'] ?? '') : '';
                                $fby   = is_array($backup) ? ($backup['created_by'] ?? 'System') : 'System';
                                $deleteBackupUrl = \Illuminate\Support\Facades\Route::has('admin.settings.backup.delete')
                                    ? route('admin.settings.backup.delete', $fname)
                                    : (\Illuminate\Support\Facades\Route::has('admin.settings.backup.destroy')
                                        ? route('admin.settings.backup.destroy', $fname)
                                        : url('/admin/settings/backup/' . urlencode($fname)));
                            @endphp
                            <tr class="hover:bg-softbg/60 transition">
                                <td class="px-5 py-3.5 font-mono text-xs font-bold text-charcoal">{{ $fname }}</td>
                                <td class="px-5 py-3.5 text-xs text-gray-600">{{ $fdate }}</td>
                                <td class="px-5 py-3.5 text-xs text-gray-600">{{ $fby }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-gray-500">{{ $fsize !== '' ? $fsize . ' KB' : '—' }}</td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-right">
                                    <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-block text-left">
                                        <button type="button" @click="open = !open" aria-label="Backup actions" class="p-2 rounded-lg text-gray-500 hover:text-charcoal hover:bg-gray-100 cursor-pointer">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                            </svg>
                                        </button>

                                        <div
                                            x-show="open"
                                            x-cloak
                                            @click.outside="open = false"
                                            class="absolute right-0 z-40 w-44 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                                   {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                                        >
                                            <a href="{{ route('admin.settings.backup.download', $fname) }}" class="w-full px-3.5 py-2 text-xs font-semibold text-problue hover:bg-softbg flex items-center gap-2.5">
                                                <span>Download JSON</span>
                                            </a>

                                            <form method="POST" action="{{ route('admin.settings.backup.restore-saved', $fname) }}" onsubmit="return confirm('Restore database from {{ addslashes($fname) }}?');">
                                                @csrf
                                                <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer">
                                                    <span>Restore Snapshot</span>
                                                </button>
                                            </form>

                                            <div class="my-1 border-t border-gray-100"></div>

                                            <form method="POST" action="{{ $deleteBackupUrl }}" onsubmit="return confirm('Delete backup file {{ addslashes($fname) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full px-3.5 py-2 text-xs font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer">
                                                    <span>Delete Backup</span>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                    No backup snapshots created yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- ADD ADMIN MODAL                                                     -->
    <!-- =================================================================== -->
    <div
        x-show="addAdminModal.open"
        x-cloak
        @keydown.escape.window="addAdminModal.open = false"
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
    >
        <div @click.outside="addAdminModal.open = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
                <h3 class="text-base font-bold text-charcoal">Add Admin (Owner / Manager)</h3>
                <button type="button" @click="addAdminModal.open = false" class="text-gray-400 hover:text-charcoal cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ $storeAdminUrl }}" x-data="{ showPwd: false, showConfirm: false }" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1.5">Full Name</label>
                    <input type="text" name="name" required class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1.5">Login Email</label>
                    <input type="email" name="email" required class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Password</label>
                        <div class="relative">
                            <input :type="showPwd ? 'text' : 'password'" name="password" required minlength="6" class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition">
                            <button
                                type="button"
                                @click="showPwd = !showPwd"
                                :aria-label="showPwd ? 'Hide password' : 'Show password'"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                            >
                                <svg x-show="!showPwd" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <svg x-show="showPwd" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-charcoal mb-1.5">Confirm Password</label>
                        <div class="relative">
                            <input :type="showConfirm ? 'text' : 'password'" name="password_confirmation" required minlength="6" class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition">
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

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="addAdminModal.open = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-forest hover:bg-forest-dark text-white text-xs font-semibold rounded-xl cursor-pointer">
                        Create Admin
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- ARCHIVE ADMIN CONFIRMATION MODAL                                    -->
    <!-- =================================================================== -->
    <div
        x-show="archiveAdminModal.open"
        x-cloak
        @keydown.escape.window="archiveAdminModal.open = false"
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
    >
        <div @click.outside="archiveAdminModal.open = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-charcoal">Archive Admin Account</h3>
                </div>
                <button type="button" @click="archiveAdminModal.open = false" class="text-gray-400 hover:text-charcoal cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" :action="archiveAdminModal.actionUrl" class="p-5 space-y-4">
                @csrf
                @method('DELETE')

                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 space-y-1">
                    <p class="text-xs text-amber-900 leading-relaxed">
                        You are about to archive <span class="font-bold" x-text="archiveAdminModal.name"></span>
                        (<span class="font-mono text-[11px]" x-text="archiveAdminModal.email"></span>).
                    </p>
                    <p class="text-[11px] text-amber-800/80">
                        Their portal login access will be revoked immediately, while audit records remain preserved. You can restore this account later.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-charcoal mb-1.5">Confirm With Your Password</label>
                    <div class="relative">
                        <input
                            :type="archiveAdminModal.showPwd ? 'text' : 'password'"
                            name="current_password"
                            required
                            placeholder="Enter your current admin password"
                            class="w-full px-3.5 py-2.5 pr-10 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:outline-none focus:border-problue focus:bg-white transition"
                        >
                        <button
                            type="button"
                            @click="archiveAdminModal.showPwd = !archiveAdminModal.showPwd"
                            :aria-label="archiveAdminModal.showPwd ? 'Hide password' : 'Show password'"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-charcoal transition cursor-pointer"
                        >
                            <svg x-show="!archiveAdminModal.showPwd" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="archiveAdminModal.showPwd" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2">
                    <button type="button" @click="archiveAdminModal.open = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-gray-600 hover:bg-gray-100 cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-xl shadow-xs cursor-pointer">
                        Confirm & Archive
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<style>[x-cloak] { display: none !important; }</style>

<script>
    function settingsManager(initialTab = 'general') {
        return {
            tab: initialTab,
            addAdminModal: {
                open: false
            },
            archiveAdminModal: {
                open: false,
                actionUrl: '',
                name: '',
                email: '',
                showPwd: false
            },
            switchTab(newTab) {
                this.tab = newTab;
                const url = new URL(window.location.href);
                url.searchParams.set('tab', newTab);
                window.history.replaceState({}, '', url);
            },
            openArchiveAdminModal(data) {
                this.archiveAdminModal.actionUrl = data.actionUrl;
                this.archiveAdminModal.name = data.name;
                this.archiveAdminModal.email = data.email;
                this.archiveAdminModal.showPwd = false;
                this.archiveAdminModal.open = true;
            }
        };
    }
</script>
@endsection
