<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Digision DigiFix') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-swiss-bg text-swiss-text">
        @php
            $user = Auth::user();
            $counts = $sidebarCounts ?? [];
            $initials = collect(explode(' ', trim($user->name)))
                ->filter()
                ->take(2)
                ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp

        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-swiss-bg">
            <!-- Mobile backdrop -->
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                @click="sidebarOpen = false"
                class="fixed inset-0 z-30 bg-swiss-text/40 lg:hidden"
                style="display: none;"
            ></div>

            <!-- Left Sidebar -->
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                class="fixed inset-y-0 left-0 z-40 w-64 bg-swiss-surface border-r border-swiss-border flex flex-col justify-between transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:shrink-0"
            >
                <div>
                    <!-- Brand -->
                    <div class="px-5 py-6 flex items-center justify-between gap-3">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-swiss-primary text-white flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <div class="leading-tight">
                                <div class="font-bold text-base text-swiss-text">DigiFix</div>
                                <div class="text-xs text-swiss-muted">PT Digision Indonesia</div>
                            </div>
                        </a>
                        <x-badge variant="chip">{{ $user->role->label() }}</x-badge>
                    </div>

                    <!-- Navigation Menu -->
                    <nav class="px-3 space-y-1">
                        @if ($user->isAdmin())
                            <a href="{{ route('admin.dashboard') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.dashboard') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                                </svg>
                                <span>Dashboard</span>
                            </a>

                            @if (Route::has('admin.tickets.index'))
                                <a href="{{ route('admin.tickets.index') }}"
                                   class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.tickets.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                                        </svg>
                                        <span>Semua Tiket</span>
                                    </span>
                                    @if (($counts['pending_claims'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['pending_claims'] }}</x-badge>
                                    @endif
                                </a>
                            @else
                                <span class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm text-swiss-muted/60 cursor-not-allowed font-medium" title="Tersedia pada tahap berikutnya">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" />
                                        </svg>
                                        <span>Semua Tiket</span>
                                    </span>
                                    @if (($counts['pending_claims'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['pending_claims'] }}</x-badge>
                                    @endif
                                </span>
                            @endif

                            @if (Route::has('admin.verifications.index'))
                                <a href="{{ route('admin.verifications.index') }}"
                                   class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.verifications.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Verifikasi Selesai</span>
                                    </span>
                                    @if (($counts['pending_verifications'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['pending_verifications'] }}</x-badge>
                                    @endif
                                </a>
                            @else
                                <span class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm text-swiss-muted/60 cursor-not-allowed font-medium" title="Tersedia pada tahap berikutnya">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Verifikasi Selesai</span>
                                    </span>
                                    @if (($counts['pending_verifications'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['pending_verifications'] }}</x-badge>
                                    @endif
                                </span>
                            @endif

                            @if (Route::has('admin.analytics.index'))
                                <a href="{{ route('admin.analytics.index') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.analytics.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                    <span>Analitik Kepuasan</span>
                                </a>
                            @else
                                <span class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-swiss-muted/60 cursor-not-allowed font-medium" title="Tersedia pada tahap berikutnya">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                    <span>Analitik Kepuasan</span>
                                </span>
                            @endif

                            <a href="{{ route('admin.employees.index') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.employees.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Karyawan &amp; Divisi</span>
                            </a>

                            <a href="{{ route('admin.master-data.index') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('admin.master-data.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Kategori &amp; Lokasi</span>
                            </a>
                        @elseif ($user->isTechnician())
                            <a href="{{ route('technician.dashboard') }}"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('technician.dashboard') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                                </svg>
                                <span>Dashboard</span>
                            </a>

                            @if (Route::has('technician.tickets.index'))
                                <a href="{{ route('technician.tickets.index') }}"
                                   class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('technician.tickets.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                        </svg>
                                        <span>Tiket &amp; Tugas</span>
                                    </span>
                                    @if (($counts['active_tasks'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['active_tasks'] }}</x-badge>
                                    @endif
                                </a>
                            @else
                                <span class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm text-swiss-muted/60 cursor-not-allowed font-medium" title="Tersedia pada tahap berikutnya">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                        </svg>
                                        <span>Tiket &amp; Tugas</span>
                                    </span>
                                    @if (($counts['active_tasks'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['active_tasks'] }}</x-badge>
                                    @endif
                                </span>
                            @endif

                            @if (Route::has('technician.history'))
                                <a href="{{ route('technician.history') }}"
                                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('technician.history') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Riwayat Selesai</span>
                                </a>
                            @else
                                <span class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-swiss-muted/60 cursor-not-allowed font-medium" title="Tersedia pada tahap berikutnya">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Riwayat Selesai</span>
                                </span>
                            @endif
                        @else
                            <a href="{{ route('tickets.index') }}"
                               class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('tickets.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                <span class="flex items-center gap-3">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Tiket Saya</span>
                                </span>
                                @if (($counts['my_tickets'] ?? 0) > 0)
                                    <x-badge variant="primary" size="sm">{{ $counts['my_tickets'] }}</x-badge>
                                @endif
                            </a>

                            @if (Route::has('feedback.index'))
                                <a href="{{ route('feedback.index') }}"
                                   class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('feedback.*') ? 'bg-swiss-chip text-swiss-primary font-semibold' : 'text-swiss-muted hover:bg-swiss-bg hover:text-swiss-text font-medium' }}">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                        </svg>
                                        <span>Beri Feedback</span>
                                    </span>
                                    @if (($counts['pending_feedback'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['pending_feedback'] }}</x-badge>
                                    @endif
                                </a>
                            @else
                                <span class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm text-swiss-muted/60 cursor-not-allowed font-medium" title="Tersedia pada tahap berikutnya">
                                    <span class="flex items-center gap-3">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                        </svg>
                                        <span>Beri Feedback</span>
                                    </span>
                                    @if (($counts['pending_feedback'] ?? 0) > 0)
                                        <x-badge variant="primary" size="sm">{{ $counts['pending_feedback'] }}</x-badge>
                                    @endif
                                </span>
                            @endif
                        @endif
                    </nav>
                </div>

                <!-- Bottom User Profile & Logout -->
                <div class="p-4 border-t border-swiss-border space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-swiss-chip text-swiss-primary flex items-center justify-center text-xs font-bold shrink-0">
                            {{ $initials }}
                        </div>
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-swiss-text truncate">{{ $user->name }}</div>
                            <div class="text-xs text-swiss-muted truncate">
                                {{ $user->specialization ?: ($user->division?->name ?? $user->role->label()) }}
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <a href="{{ route('profile.edit') }}" class="text-swiss-muted hover:text-swiss-primary font-medium">
                            Profil
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-priority-critical-text hover:underline font-medium">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <!-- Main Content -->
            <div class="flex-1 flex flex-col min-w-0">
                <!-- Mobile Top Bar -->
                <header class="lg:hidden bg-swiss-surface border-b border-swiss-border px-4 py-3 flex items-center justify-between">
                    <button @click="sidebarOpen = true" type="button" class="p-2 rounded-lg text-swiss-muted hover:bg-swiss-bg">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <span class="font-bold text-swiss-text">DigiFix</span>
                    <x-badge variant="chip">{{ $user->role->label() }}</x-badge>
                </header>

                <!-- Optional Breeze Header Slot -->
                @isset($header)
                    <div class="bg-swiss-surface border-b border-swiss-border px-6 lg:px-8 py-5">
                        {{ $header }}
                    </div>
                @endisset

                <main class="flex-1 p-6 lg:p-8 max-w-7xl w-full mx-auto">
                    @if (session('success'))
                        <div x-data="{ show: true }" x-show="show" class="mb-6 rounded-xl border border-status-done-text/20 bg-status-done-bg px-4 py-3 text-sm font-medium text-status-done-text flex items-center justify-between">
                            <span>{{ session('success') }}</span>
                            <button type="button" @click="show = false" class="text-status-done-text/70 hover:text-status-done-text">&times;</button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div x-data="{ show: true }" x-show="show" class="mb-6 rounded-xl border border-priority-critical-text/20 bg-priority-critical-bg px-4 py-3 text-sm font-medium text-priority-critical-text flex items-center justify-between">
                            <span>{{ session('error') }}</span>
                            <button type="button" @click="show = false" class="text-priority-critical-text/70 hover:text-priority-critical-text">&times;</button>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
