@extends('layouts.app')

@section('title', 'Employees')
@section('page-title', 'Employee Management')

@section('content')
@php
    $view          = $view ?? request()->get('view', 'active');
    $search        = $search ?? trim((string) request()->get('search', ''));
    $activeCount   = $activeCount ?? \App\Models\Employee::count();
    $archivedCount = $archivedCount ?? \App\Models\Employee::onlyTrashed()->count();

    $resolveAvatar = function ($emp) {
        $rawPhoto = $emp->photo ?? $emp->photo_path ?? $emp->profile_photo ?? $emp->avatar ?? null;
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

        $parts    = preg_split('/\s+/', trim((string) $emp->full_name)) ?: [];
        $first    = mb_substr($parts[0] ?? 'E', 0, 1);
        $last     = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        $initials = strtoupper($first . $last);

        return [$photoUrl, $initials];
    };
@endphp

<div x-data="employeeManager()" class="space-y-4 sm:space-y-5 min-w-0">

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
        <div class="p-4 rounded-2xl bg-alertred text-white shadow-sm">
            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- =================================================================== -->
    <!-- UNIFIED TOP ACTION & SEARCH BAR                                     -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">

        <!-- Active vs. Archived Tabs -->
        <div class="grid grid-cols-2 sm:flex items-center gap-2 sm:gap-2.5">
            <a
                href="{{ route('admin.employees.index', ['view' => 'active', 'search' => $search]) }}"
                class="justify-center px-2.5 sm:px-4 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition inline-flex items-center gap-1.5 sm:gap-2
                    {{ $view === 'active' ? 'bg-forest text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                <span>Active Staff</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $view === 'active' ? 'bg-white/20 text-white' : 'bg-white text-gray-600' }}">
                    {{ $activeCount }}
                </span>
            </a>

            <a
                href="{{ route('admin.employees.index', ['view' => 'archived', 'search' => $search]) }}"
                class="justify-center px-2.5 sm:px-4 py-2.5 rounded-xl text-sm font-semibold whitespace-nowrap transition inline-flex items-center gap-1.5 sm:gap-2
                    {{ $view === 'archived' ? 'bg-charcoal text-white shadow-2xs' : 'bg-softbg text-charcoal hover:bg-gray-200' }}"
            >
                <span>Archived</span>
                <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $view === 'archived' ? 'bg-white/20 text-white' : 'bg-white text-gray-600' }}">
                    {{ $archivedCount }}
                </span>
            </a>
        </div>

        <!-- Inline Search + Add Employee Button -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <form method="GET" action="{{ route('admin.employees.index') }}" class="relative flex-1 sm:w-72">
                <input type="hidden" name="view" value="{{ $view }}">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search name, QR, or PIN..."
                    class="w-full pl-3.5 pr-12 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue transition"
                >
                <div class="absolute inset-y-0 right-3 flex items-center gap-1.5">
                    @if($search !== '')
                        <a
                            href="{{ route('admin.employees.index', ['view' => $view]) }}"
                            title="Clear search"
                            class="text-gray-400 hover:text-alertred text-sm font-bold px-1"
                        >
                            ✕
                        </a>
                    @endif
                    <button
                        type="submit"
                        aria-label="Search"
                        class="text-gray-500 hover:text-charcoal cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                    </button>
                </div>
            </form>

            @if($view === 'active')
                <button
                    type="button"
                    @click="openAddModal()"
                    class="justify-center px-5 py-2.5 bg-forest hover:bg-forest-dark text-white text-sm font-bold rounded-xl shadow-xs transition cursor-pointer inline-flex items-center gap-2 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Add Employee</span>
                </button>
            @endif
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- EMPLOYEE LIST CONTAINER                                             -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-visible">

        <!-- MOBILE & TABLET VIEW: STACKED EMPLOYEE CARDS -->
        <div class="lg:hidden divide-y divide-gray-200">
            @forelse($employees as $emp)
                @php
                    [$photoUrl, $initials] = $resolveAvatar($emp);
                    $attendancesCount      = $emp->attendances_count ?? $emp->attendances()->count();
                @endphp
                <div x-data="{ showQr: false, showPin: false }" class="p-4 space-y-3">
                    <!-- Row 1: Avatar + Full Name & Position + Action Menu -->
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="relative w-11 h-11 rounded-full bg-forest/15 text-forest font-extrabold text-sm flex items-center justify-center shrink-0 overflow-hidden border border-forest/20">
                                <span>{{ $initials }}</span>
                                @if($photoUrl)
                                    <img
                                        src="{{ $photoUrl }}"
                                        alt="{{ $emp->full_name }}"
                                        onerror="this.remove()"
                                        class="absolute inset-0 w-full h-full object-cover"
                                    >
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-base text-charcoal leading-snug break-words">{{ $emp->full_name }}</p>
                                <p class="text-sm text-gray-500 truncate mt-0.5">{{ $emp->position }}</p>
                            </div>
                        </div>

                        <!-- Horizontal 3-Dots Action Dropdown -->
                        <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative shrink-0 -mr-1.5">
                            <button
                                type="button"
                                @click="open = !open"
                                aria-label="Employee actions"
                                class="w-10 h-10 inline-flex items-center justify-center rounded-xl text-gray-500 hover:text-charcoal hover:bg-gray-100 focus:outline-none transition cursor-pointer"
                            >
                                <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                </svg>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="transform opacity-0 scale-95"
                                x-transition:enter-end="transform opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="transform opacity-100 scale-100"
                                x-transition:leave-end="transform opacity-0 scale-95"
                                class="absolute right-0 z-40 w-52 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                       {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                            >
                                @if($view === 'active')
                                    <button
                                        type="button"
                                        @click="open = false; openEditModal({
                                            updateUrl: '{{ route('admin.employees.update', $emp->id) }}',
                                            full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                            position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                            email: {{ \Illuminate\Support\Js::from($emp->user?->email ?? ($emp->email ?? '')) }},
                                            contact_number: {{ \Illuminate\Support\Js::from($emp->contact_number ?? '') }},
                                            date_hired: '{{ $emp->date_hired ? \Carbon\Carbon::parse($emp->date_hired)->format('Y-m-d') : '' }}',
                                            photo_url: {{ \Illuminate\Support\Js::from($photoUrl) }},
                                            initials: {{ \Illuminate\Support\Js::from($initials) }}
                                        })"
                                        class="w-full px-4 py-2.5 text-sm font-semibold text-charcoal hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                    >
                                        <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        <span>Edit Details</span>
                                    </button>

                                    <a
                                        href="{{ route('admin.employees.id-card', $emp->id) }}"
                                        target="_blank"
                                        @click="open = false"
                                        class="w-full px-4 py-2.5 text-sm font-semibold text-problue hover:bg-softbg flex items-center gap-2.5"
                                    >
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                                        </svg>
                                        <span>QR ID Card</span>
                                    </a>

                                    <div class="my-1 border-t border-gray-100"></div>

                                    <button
                                        type="button"
                                        @click="open = false; openArchiveModal({
                                            archiveUrl: '{{ route('admin.employees.destroy', $emp->id) }}',
                                            full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                            position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                            qr_code: {{ \Illuminate\Support\Js::from($emp->qr_code) }}
                                        })"
                                        class="w-full px-4 py-2.5 text-sm font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                    >
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                        </svg>
                                        <span>Archive Staff</span>
                                    </button>
                                @else
                                    <form method="POST" action="{{ route('admin.archives.restore', $emp->id) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="w-full px-4 py-2.5 text-sm font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                        >
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                            <span>Restore Staff</span>
                                        </button>
                                    </form>

                                    <div class="my-1 border-t border-gray-100"></div>

                                    @if($attendancesCount === 0)
                                        <button
                                            type="button"
                                            @click="open = false; openForceDeleteModal({
                                                forceDeleteUrl: '{{ route('admin.archives.force-delete', $emp->id) }}',
                                                full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                                qr_code: {{ \Illuminate\Support\Js::from($emp->qr_code) }}
                                            })"
                                            class="w-full px-4 py-2.5 text-sm font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                        >
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            <span>Delete Permanently</span>
                                        </button>
                                    @else
                                        <div class="px-4 py-2 text-xs text-gray-400 flex items-start gap-2.5 select-none">
                                            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                            </svg>
                                            <div>
                                                <span class="block font-semibold text-gray-500">Delete Locked</span>
                                                <span class="block text-[11px] leading-tight">Has {{ $attendancesCount }} DTR {{ \Illuminate\Support\Str::plural('log', $attendancesCount) }}</span>
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Full-Width Email & Contact Details -->
                    <div class="space-y-1 text-xs">
                        <p class="text-problue font-medium truncate">
                            {{ $emp->user?->email ?? ($emp->email ?? 'No login email') }}
                        </p>
                        @if($emp->contact_number)
                            <p class="text-gray-500 font-medium">
                                {{ $emp->contact_number }}
                            </p>
                        @endif
                    </div>

                    <!-- Row 3: Side-by-Side QR & 6-Digit PIN Pills -->
                    <div class="grid grid-cols-2 gap-2 pt-0.5">
                        <div class="flex items-center justify-between gap-1.5 font-mono text-xs font-bold px-2.5 py-1.5 rounded-lg bg-softbg border border-gray-200 text-charcoal min-w-0">
                            <span class="truncate" x-text="showQr ? {{ \Illuminate\Support\Js::from($emp->qr_code) }} : 'QR: ••••••'">QR: ••••••</span>
                            <button
                                type="button"
                                @click="showQr = !showQr"
                                :aria-label="showQr ? 'Hide QR code' : 'Show QR code'"
                                class="text-gray-500 hover:text-charcoal shrink-0 cursor-pointer"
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

                        <div class="flex items-center justify-between gap-1.5 font-mono text-xs font-bold px-2.5 py-1.5 rounded-lg bg-success/10 border border-forest/15 text-forest min-w-0">
                            <span class="truncate" x-text="showPin ? {{ \Illuminate\Support\Js::from($emp->pin_code) }} : 'PIN: ••••••'">PIN: ••••••</span>
                            <button
                                type="button"
                                @click="showPin = !showPin"
                                :aria-label="showPin ? 'Hide PIN' : 'Show PIN'"
                                class="text-forest/70 hover:text-forest shrink-0 cursor-pointer"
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
                    </div>
                </div>
            @empty
                <div class="px-5 py-12 text-center text-base text-gray-500">
                    No {{ $view }} employees found{{ $search !== '' ? ' matching "' . $search . '"' : '' }}.
                </div>
            @endforelse
        </div>

        <!-- DESKTOP VIEW: STREAMLINED 6-COLUMN EMPLOYEES TABLE (FITS 100% WIDTH) -->
        <div class="hidden lg:block overflow-visible">
            <table class="w-full table-fixed text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs uppercase tracking-wider text-gray-600 font-bold">
                        <th class="w-[26%] px-3.5 xl:px-5 py-4 rounded-tl-2xl">Employee</th>
                        <th class="w-[24%] px-3.5 xl:px-5 py-4">Role &amp; Login</th>
                        <th class="w-[17%] px-3 xl:px-5 py-4">QR Code</th>
                        <th class="w-[13%] px-3 xl:px-5 py-4">6-Digit PIN</th>
                        <th class="w-[12%] px-3 xl:px-5 py-4">Date Hired</th>
                        <th class="w-[8%] px-2 xl:px-4 py-4 text-center rounded-tr-2xl">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-charcoal">
                    @forelse($employees as $emp)
                        @php
                            [$photoUrl, $initials] = $resolveAvatar($emp);
                            $attendancesCount      = $emp->attendances_count ?? $emp->attendances()->count();
                        @endphp
                        <tr x-data="{ showQr: false, showPin: false }" class="hover:bg-softbg/60 transition">
                            <!-- Employee Avatar, Name & Contact -->
                            <td class="px-3.5 xl:px-5 py-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="relative w-10 h-10 rounded-full bg-forest/15 text-forest font-extrabold text-sm flex items-center justify-center shrink-0 overflow-hidden border border-forest/20">
                                        <span>{{ $initials }}</span>
                                        @if($photoUrl)
                                            <img
                                                src="{{ $photoUrl }}"
                                                alt="{{ $emp->full_name }}"
                                                onerror="this.remove()"
                                                class="absolute inset-0 w-full h-full object-cover"
                                            >
                                        @endif
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-base font-bold text-charcoal leading-snug truncate" title="{{ $emp->full_name }}">
                                            {{ $emp->full_name }}
                                        </p>
                                        @if($emp->contact_number)
                                            <p class="text-sm text-gray-500 mt-0.5 truncate">{{ $emp->contact_number }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Position & Portal Login Email -->
                            <td class="px-3.5 xl:px-5 py-4">
                                <p class="text-sm font-semibold text-charcoal truncate" title="{{ $emp->position }}">
                                    {{ $emp->position }}
                                </p>
                                <p class="text-sm text-problue font-medium mt-0.5 truncate" title="{{ $emp->user?->email ?? ($emp->email ?? '—') }}">
                                    {{ $emp->user?->email ?? ($emp->email ?? '—') }}
                                </p>
                            </td>

                            <!-- QR Code Cell (Hidden by Default + Eye Toggle) -->
                            <td class="px-3 xl:px-5 py-4 font-mono text-sm font-semibold whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-softbg border border-gray-200 max-w-full">
                                    <span class="truncate" x-text="showQr ? {{ \Illuminate\Support\Js::from($emp->qr_code) }} : '••••••••'">••••••••</span>
                                    <button
                                        type="button"
                                        @click="showQr = !showQr"
                                        :title="showQr ? 'Hide QR Code' : 'Show QR Code'"
                                        :aria-label="showQr ? 'Hide QR Code' : 'Show QR Code'"
                                        class="text-gray-500 hover:text-charcoal transition cursor-pointer shrink-0"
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
                            </td>

                            <!-- 6-Digit PIN Cell (Hidden by Default + Eye Toggle) -->
                            <td class="px-3 xl:px-5 py-4 font-mono text-sm font-bold text-forest whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-success/10 border border-forest/15">
                                    <span x-text="showPin ? {{ \Illuminate\Support\Js::from($emp->pin_code) }} : '••••••'">••••••</span>
                                    <button
                                        type="button"
                                        @click="showPin = !showPin"
                                        :title="showPin ? 'Hide 6-Digit PIN' : 'Show 6-Digit PIN'"
                                        :aria-label="showPin ? 'Hide 6-Digit PIN' : 'Show 6-Digit PIN'"
                                        class="text-forest/70 hover:text-forest transition cursor-pointer shrink-0"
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
                            </td>

                            <!-- Date Hired -->
                            <td class="px-3 xl:px-5 py-4 text-sm text-gray-600 whitespace-nowrap">
                                {{ $emp->date_hired ? \Carbon\Carbon::parse($emp->date_hired)->format('M d, Y') : '—' }}
                            </td>

                            <!-- Centered Horizontal 3-Dots Action Dropdown -->
                            <td class="px-2 xl:px-4 py-4 whitespace-nowrap text-center">
                                <div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-flex justify-center">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        aria-label="Employee actions"
                                        class="w-9 h-9 inline-flex items-center justify-center rounded-xl text-gray-500 hover:text-charcoal hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-forest/30 transition cursor-pointer"
                                    >
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                        </svg>
                                    </button>

                                    <div
                                        x-show="open"
                                        x-cloak
                                        @click.outside="open = false"
                                        x-transition:enter="transition ease-out duration-100"
                                        x-transition:enter-start="transform opacity-0 scale-95"
                                        x-transition:enter-end="transform opacity-100 scale-100"
                                        x-transition:leave="transition ease-in duration-75"
                                        x-transition:leave-start="transform opacity-100 scale-100"
                                        x-transition:leave-end="transform opacity-0 scale-95"
                                        class="absolute right-0 z-40 w-52 rounded-xl bg-white shadow-lg border border-gray-200 py-1.5 text-left
                                               {{ ($loop->remaining < 2 && $loop->count > 2) ? 'bottom-full mb-1.5 origin-bottom-right' : 'top-full mt-1.5 origin-top-right' }}"
                                    >
                                        @if($view === 'active')
                                            <button
                                                type="button"
                                                @click="open = false; openEditModal({
                                                    updateUrl: '{{ route('admin.employees.update', $emp->id) }}',
                                                    full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                    position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                                    email: {{ \Illuminate\Support\Js::from($emp->user?->email ?? ($emp->email ?? '')) }},
                                                    contact_number: {{ \Illuminate\Support\Js::from($emp->contact_number ?? '') }},
                                                    date_hired: '{{ $emp->date_hired ? \Carbon\Carbon::parse($emp->date_hired)->format('Y-m-d') : '' }}',
                                                    photo_url: {{ \Illuminate\Support\Js::from($photoUrl) }},
                                                    initials: {{ \Illuminate\Support\Js::from($initials) }}
                                                })"
                                                class="w-full px-4 py-2.5 text-sm font-semibold text-charcoal hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                            >
                                                <svg class="w-4 h-4 text-gray-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                <span>Edit Details</span>
                                            </button>

                                            <a
                                                href="{{ route('admin.employees.id-card', $emp->id) }}"
                                                target="_blank"
                                                @click="open = false"
                                                class="w-full px-4 py-2.5 text-sm font-semibold text-problue hover:bg-softbg flex items-center gap-2.5"
                                            >
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                                                </svg>
                                                <span>QR ID Card</span>
                                            </a>

                                            <div class="my-1 border-t border-gray-100"></div>

                                            <button
                                                type="button"
                                                @click="open = false; openArchiveModal({
                                                    archiveUrl: '{{ route('admin.employees.destroy', $emp->id) }}',
                                                    full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                    position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                                    qr_code: {{ \Illuminate\Support\Js::from($emp->qr_code) }}
                                                })"
                                                class="w-full px-4 py-2.5 text-sm font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                            >
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                                </svg>
                                                <span>Archive Staff</span>
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('admin.archives.restore', $emp->id) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="w-full px-4 py-2.5 text-sm font-semibold text-forest hover:bg-softbg flex items-center gap-2.5 cursor-pointer"
                                                >
                                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                    </svg>
                                                    <span>Restore Staff</span>
                                                </button>
                                            </form>

                                            <div class="my-1 border-t border-gray-100"></div>

                                            @if($attendancesCount === 0)
                                                <button
                                                    type="button"
                                                    @click="open = false; openForceDeleteModal({
                                                        forceDeleteUrl: '{{ route('admin.archives.force-delete', $emp->id) }}',
                                                        full_name: {{ \Illuminate\Support\Js::from($emp->full_name) }},
                                                        position: {{ \Illuminate\Support\Js::from($emp->position) }},
                                                        qr_code: {{ \Illuminate\Support\Js::from($emp->qr_code) }}
                                                    })"
                                                    class="w-full px-4 py-2.5 text-sm font-semibold text-alertred hover:bg-alertred/10 flex items-center gap-2.5 cursor-pointer"
                                                >
                                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    <span>Delete Permanently</span>
                                                </button>
                                            @else
                                                <div class="px-4 py-2 text-xs text-gray-400 flex items-start gap-2.5 select-none">
                                                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                    </svg>
                                                    <div>
                                                        <span class="block font-semibold text-gray-500">Delete Locked</span>
                                                        <span class="block text-[11px] leading-tight">Has {{ $attendancesCount }} DTR {{ \Illuminate\Support\Str::plural('log', $attendancesCount) }}</span>
                                                    </div>
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-base text-gray-500">
                                No {{ $view }} employees found{{ $search !== '' ? ' matching "' . $search . '"' : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="px-4 sm:px-5 py-4 border-t border-gray-200 bg-gray-50 rounded-b-2xl">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 1: ADD NEW EMPLOYEE                                           -->
    <!-- =================================================================== -->
    <div
        x-show="addModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4 overflow-y-auto"
        @keydown.escape.window="addModalOpen = false"
    >
        <div @click.outside="addModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-lg my-auto p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3.5">
                <div>
                    <h3 class="text-lg font-bold text-charcoal">Add New Employee</h3>
                    <p class="text-sm text-gray-500">Auto-generates a unique QR ID and 6-digit PIN.</p>
                </div>
                <button type="button" @click="addModalOpen = false" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-charcoal text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.employees.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Full Name *</label>
                        <input type="text" name="full_name" required placeholder="Juan Dela Cruz" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Position *</label>
                        <input type="text" name="position" required placeholder="Field Technician" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Portal Login Email *</label>
                        <input type="email" name="email" required placeholder="juan@wangjee.com" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Initial Password *</label>
                        <input type="password" name="password" required minlength="6" placeholder="Min. 6 characters" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Contact Number</label>
                        <input type="text" name="contact_number" placeholder="09XX XXX XXXX" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Date Hired *</label>
                        <input type="date" name="date_hired" value="{{ now()->toDateString() }}" required class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-forest">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-charcoal mb-1.5">Profile Photo (Optional)</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-sm text-gray-600 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-forest/10 file:text-forest hover:file:bg-forest/20 cursor-pointer">
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-forest hover:bg-forest-dark text-white text-sm font-bold shadow-sm cursor-pointer">
                        Save Employee
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 2: EDIT EMPLOYEE PROFILE                                      -->
    <!-- =================================================================== -->
    <div
        x-show="editModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4 overflow-y-auto"
        @keydown.escape.window="editModalOpen = false"
    >
        <div @click.outside="editModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-lg my-auto p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3.5">
                <div class="flex items-center gap-3">
                    <div class="relative w-11 h-11 rounded-full bg-forest/15 text-forest font-extrabold text-sm flex items-center justify-center overflow-hidden border border-forest/20 shrink-0">
                        <span x-text="editForm.initials"></span>
                        <img x-show="editForm.photo_url" :src="editForm.photo_url" alt="" class="absolute inset-0 w-full h-full object-cover">
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-charcoal">Edit Employee Profile</h3>
                        <p class="text-sm text-gray-500" x-text="editForm.full_name"></p>
                    </div>
                </div>
                <button type="button" @click="editModalOpen = false" class="w-9 h-9 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-charcoal text-lg font-bold flex items-center justify-center cursor-pointer">✕</button>
            </div>

            <form method="POST" :action="editForm.updateUrl" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Full Name *</label>
                        <input type="text" name="full_name" x-model="editForm.full_name" required class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Position *</label>
                        <input type="text" name="position" x-model="editForm.position" required class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-charcoal mb-1.5">Portal Login Email *</label>
                    <input type="email" name="email" x-model="editForm.email" required class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Contact Number</label>
                        <input type="text" name="contact_number" x-model="editForm.contact_number" class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-charcoal mb-1.5">Date Hired *</label>
                        <input type="date" name="date_hired" x-model="editForm.date_hired" required class="w-full px-3.5 py-2.5 bg-softbg border border-gray-300 rounded-xl text-sm text-charcoal focus:bg-white focus:outline-none focus:border-problue">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-charcoal mb-1.5">Update Profile Photo (Optional)</label>
                    <input type="file" name="photo" accept="image/*" class="w-full text-sm text-gray-600 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-problue/10 file:text-problue hover:file:bg-problue/20 cursor-pointer">
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-100">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-problue hover:bg-blue-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 3: ARCHIVE EMPLOYEE CONFIRMATION                              -->
    <!-- =================================================================== -->
    <div
        x-show="archiveModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4"
        @keydown.escape.window="archiveModalOpen = false"
    >
        <div @click.outside="archiveModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-sm p-5 sm:p-6 space-y-4">
            <h3 class="text-lg font-bold text-charcoal">Archive Employee?</h3>
            <p class="text-sm text-gray-600 leading-relaxed">
                Archiving <strong class="text-charcoal" x-text="archiveForm.full_name"></strong>
                (<span class="font-mono text-xs" x-text="archiveForm.qr_code"></span>) will deactivate their QR/PIN and revoke portal login access while preserving historical attendance records.
            </p>

            <form method="POST" :action="archiveForm.archiveUrl" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                @method('DELETE')

                <button type="button" @click="archiveModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-alertred hover:bg-red-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Archive Staff
                </button>
            </form>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- MODAL 4: PERMANENT DELETE CONFIRMATION (0 ATTENDANCE LOGS ONLY)     -->
    <!-- =================================================================== -->
    <div
        x-show="forceDeleteModalOpen"
        x-cloak
        class="fixed inset-0 !mt-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-3 sm:p-4"
        @keydown.escape.window="forceDeleteModalOpen = false"
    >
        <div @click.outside="forceDeleteModalOpen = false" class="bg-white rounded-2xl shadow-xl border border-gray-200 w-full max-w-sm p-5 sm:p-6 space-y-4">
            <h3 class="text-lg font-bold text-alertred">Delete Employee Permanently?</h3>
            <p class="text-sm text-gray-600 leading-relaxed">
                This will permanently remove <strong class="text-charcoal" x-text="forceDeleteForm.full_name"></strong>
                (<span class="font-mono text-xs" x-text="forceDeleteForm.qr_code"></span>), their portal login, and assigned schedules. This action cannot be undone.
            </p>

            <form method="POST" :action="forceDeleteForm.forceDeleteUrl" class="flex items-center justify-end gap-2.5 pt-2">
                @csrf
                @method('DELETE')

                <button type="button" @click="forceDeleteModalOpen = false" class="px-4 py-2.5 rounded-xl bg-softbg hover:bg-gray-200 text-charcoal text-sm font-semibold cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-alertred hover:bg-red-700 text-white text-sm font-bold shadow-sm cursor-pointer">
                    Delete Permanently
                </button>
            </form>
        </div>
    </div>

</div>

<style>
    [x-cloak] { display: none !important; }
</style>

<script>
function employeeManager() {
    return {
        addModalOpen: false,
        editModalOpen: false,
        archiveModalOpen: false,
        forceDeleteModalOpen: false,

        editForm: {
            updateUrl: '',
            full_name: '',
            position: '',
            email: '',
            contact_number: '',
            date_hired: '',
            photo_url: null,
            initials: '',
        },

        archiveForm: {
            archiveUrl: '',
            full_name: '',
            position: '',
            qr_code: '',
        },

        forceDeleteForm: {
            forceDeleteUrl: '',
            full_name: '',
            position: '',
            qr_code: '',
        },

        openAddModal() {
            this.addModalOpen = true;
        },

        openEditModal(payload) {
            this.editForm = { ...payload };
            this.editModalOpen = true;
        },

        openArchiveModal(payload) {
            this.archiveForm = { ...payload };
            this.archiveModalOpen = true;
        },

        openForceDeleteModal(payload) {
            this.forceDeleteForm = { ...payload };
            this.forceDeleteModalOpen = true;
        },
    };
}
</script>
@endsection
