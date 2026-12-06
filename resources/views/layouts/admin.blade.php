<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Admin — ' . config('app.name', 'ARSIPKULIAH'))</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-stmik-in.png') }}">

        <x-pwa-head />
        <x-theme-init />
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen overflow-x-clip bg-neutral-50 font-sans text-neutral-900 antialiased">
        @php
            $isAppShellRequest = request()->header('X-App-Shell') === '1';
        @endphp

        @unless ($isAppShellRequest)
            <x-toast />
        @endunless

        @php
            $admin = $sidebarAdmin ?? auth()->user();
            $pendingVerifications = $sidebarPendingVerificationsCount ?? 0;
            $pendingReports = $sidebarPendingReportsCount ?? 0;
            $adminInitialNotif = $adminNotifSummary ?? [
                'pending_verifications' => $pendingVerifications,
                'pending_reports' => $pendingReports,
                'total' => $pendingVerifications + $pendingReports,
            ];
        @endphp

        <div
            x-data="arsipCreateLiveShell({
                role: 'admin',
                pollUrl: @js(route('admin.notifications.summary')),
                initialNotif: @js($adminInitialNotif),
            })"
            data-app-shell
            data-app-role="admin"
            @arsip-sync-notif.window="notif = $event.detail || notif"
            @arsip-close-sidebar.window="sidebarOpen = false"
            class="flex min-h-screen"
        >
            @unless ($isAppShellRequest)
                {{-- Mobile Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-transition.opacity
                @click="sidebarOpen = false"
                style="display: none;"
                class="fixed inset-0 z-30 bg-neutral-900/40 lg:hidden"
                aria-hidden="true"
            ></div>

            {{-- Left Admin Sidebar (w-64 expanded / w-20 collapsed, sticky on desktop) --}}
            <aside
                data-app-aside
                :class="{
                    'translate-x-0': sidebarOpen,
                    '-translate-x-full': !sidebarOpen,
                    'lg:w-20 sidebar-collapsed': sidebarCollapsed,
                    'lg:w-64': !sidebarCollapsed,
                }"
                class="pwa-safe-y fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full shrink-0 flex-col border-r border-neutral-200 bg-white transition-[width,transform] duration-200 ease-out lg:sticky lg:top-0 lg:bottom-auto lg:left-auto lg:h-screen lg:translate-x-0 lg:self-start"
            >
                {{-- Brand --}}
                <div
                    :class="sidebarCollapsed ? 'lg:justify-center lg:px-3' : ''"
                    class="flex h-16 shrink-0 items-center justify-between border-b border-neutral-200 px-5"
                >
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5" title="ARSIPKULIAH — Panel Admin">
                        <img
                            src="{{ asset('images/logo-stmik-in.png') }}"
                            alt="Logo STMIK IN Pekanbaru"
                            class="h-9 w-9 shrink-0 object-contain"
                        >
                        <div :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            <span class="block text-sm font-semibold leading-none tracking-tight text-neutral-900">
                                {{ config('app.name', 'ARSIPKULIAH') }}
                            </span>
                            <span class="mt-0.5 block text-[11px] leading-none text-neutral-500">Panel Admin</span>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="rounded-lg p-1.5 text-neutral-500 hover:bg-neutral-100 lg:hidden"
                        aria-label="Tutup menu"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Admin Menu per DESIGN.md Section 5 --}}
                <nav
                    data-app-sidebar-nav
                    :class="sidebarCollapsed ? 'lg:px-3' : ''"
                    class="sidebar-scroll flex-1 space-y-1 overflow-y-auto px-4 py-4"
                >
                    <a
                        href="{{ route('admin.dashboard') }}"
                        title="Dashboard"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.dashboard'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.dashboard'),
                        ])
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="7" height="9" x="3" y="3" rx="1" />
                            <rect width="7" height="5" x="14" y="3" rx="1" />
                            <rect width="7" height="9" x="14" y="12" rx="1" />
                            <rect width="7" height="5" x="3" y="16" rx="1" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Dashboard</span>
                    </a>

                    <a
                        href="{{ route('admin.verifications.index') }}"
                        title="Verifikasi Mahasiswa{{ $pendingVerifications > 0 ? ' (' . $pendingVerifications . ' menunggu)' : '' }}"
                        :title="adminVerifTitle()"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center justify-between rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.verifications.*'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.verifications.*'),
                        ])
                    >
                        <span class="flex items-center gap-3">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <polyline points="16 11 18 13 22 9" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Verifikasi Mahasiswa</span>
                        </span>

                        <span
                            x-show="Number(notif.pending_verifications || 0) > 0"
                            @if ($pendingVerifications === 0) style="display: none;" @endif
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            x-text="notif.pending_verifications"
                            class="inline-flex min-w-5 items-center justify-center rounded-full border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-700"
                        >
                            {{ $pendingVerifications }}
                        </span>
                        <span
                            x-show="Number(notif.pending_verifications || 0) > 0"
                            @if ($pendingVerifications === 0) style="display: none;" @endif
                            :class="sidebarCollapsed ? 'lg:block' : 'lg:hidden'"
                            class="absolute top-2 right-2.5 hidden h-2 w-2 rounded-full bg-amber-500"
                            aria-hidden="true"
                        ></span>
                    </a>

                    <a
                        href="{{ route('admin.students.index') }}"
                        title="Kelola Mahasiswa"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.students.*'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.students.*'),
                        ])
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Kelola Mahasiswa</span>
                    </a>

                    <a
                        href="{{ route('admin.master-data.index') }}"
                        title="Master Data"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.master-data.*'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.master-data.*'),
                        ])
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <ellipse cx="12" cy="5" rx="9" ry="3" />
                            <path d="M3 5v14a9 3 0 0 0 18 0V5" />
                            <path d="M3 12a9 3 0 0 0 18 0" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Master Data</span>
                    </a>

                    <a
                        href="{{ route('admin.public-archives.index') }}"
                        title="Arsip Publik"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.public-archives.*'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.public-archives.*'),
                        ])
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                            <path d="M2 12h20" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Arsip Publik</span>
                    </a>

                    <a
                        href="{{ route('admin.reports.index') }}"
                        title="Laporan Arsip{{ $pendingReports > 0 ? ' (' . $pendingReports . ' menunggu)' : '' }}"
                        :title="adminReportsTitle()"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center justify-between rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.reports.*'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.reports.*'),
                        ])
                    >
                        <span class="flex items-center gap-3">
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" />
                                <line x1="4" x2="4" y1="22" y2="15" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Laporan Arsip</span>
                        </span>
                        <span
                            x-show="Number(notif.pending_reports || 0) > 0"
                            @if ($pendingReports === 0) style="display: none;" @endif
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            x-text="notif.pending_reports"
                            class="inline-flex min-w-5 items-center justify-center rounded-full border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-700"
                        >
                            {{ $pendingReports }}
                        </span>
                        <span
                            x-show="Number(notif.pending_reports || 0) > 0"
                            @if ($pendingReports === 0) style="display: none;" @endif
                            :class="sidebarCollapsed ? 'lg:block' : 'lg:hidden'"
                            class="absolute top-2 right-2.5 hidden h-2 w-2 rounded-full bg-amber-500"
                            aria-hidden="true"
                        ></span>
                    </a>

                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        title="Audit Log"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.audit-logs.*'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.audit-logs.*'),
                        ])
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <polyline points="14 2 14 8 20 8" />
                            <line x1="16" x2="8" y1="13" y2="13" />
                            <line x1="16" x2="8" y1="17" y2="17" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Audit Log</span>
                    </a>

                    <a
                        href="{{ route('admin.settings.index') }}"
                        title="Pengaturan Sistem"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                        @class([
                            'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                            'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('admin.settings.*'),
                            'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('admin.settings.*'),
                        ])
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="3" />
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Pengaturan Sistem</span>
                    </a>
                </nav>

                {{-- Admin Footer --}}
                <div :class="sidebarCollapsed ? 'lg:px-3' : ''" class="shrink-0 border-t border-neutral-200 p-4">
                    <div :class="sidebarCollapsed ? 'lg:justify-center' : ''" class="flex items-center gap-3" title="{{ $admin?->name }} — Administrator">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold text-white">
                            AD
                        </span>
                        <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-neutral-900">
                                {{ $admin?->name }}
                            </p>
                            <p class="truncate text-xs text-neutral-500">
                                Administrator
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar"
                            :class="sidebarCollapsed ? 'lg:px-0' : ''"
                            class="flex w-full items-center justify-center gap-2 rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                <polyline points="16 17 21 12 16 7" />
                                <line x1="21" x2="9" y1="12" y2="12" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>
            @endunless

            {{-- Main Content Area --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header data-app-header class="pwa-header-safe sticky top-0 z-20 flex h-14 items-center justify-between gap-2 border-b border-neutral-200 bg-white px-3.5 sm:h-16 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white p-1.5 shadow-2xs lg:hidden"
                            aria-label="Ke beranda Admin {{ config('app.name', 'ARSIPKULIAH') }}"
                        >
                            <img
                                src="{{ asset('images/logo-stmik-in.png') }}"
                                alt="Logo {{ config('app.name', 'ARSIPKULIAH') }}"
                                class="h-full w-full object-contain"
                            >
                        </a>

                        <button
                            type="button"
                            @click="toggleSidebar()"
                            :title="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                            :aria-label="sidebarCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'"
                            :aria-expanded="(!sidebarCollapsed).toString()"
                            class="hidden shrink-0 rounded-lg border border-neutral-200 p-2 text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900 lg:inline-flex"
                        >
                            <svg x-show="!sidebarCollapsed" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="18" height="18" x="3" y="3" rx="2" />
                                <path d="M9 3v18" />
                                <path d="m16 15-3-3 3-3" />
                            </svg>
                            <svg x-show="sidebarCollapsed" style="display: none;" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect width="18" height="18" x="3" y="3" rx="2" />
                                <path d="M9 3v18" />
                                <path d="m14 9 3 3-3 3" />
                            </svg>
                        </button>

                        <div data-app-breadcrumb class="min-w-0 truncate text-xs font-semibold text-neutral-800 sm:text-sm lg:font-normal lg:text-neutral-500">
                            @yield('breadcrumb', 'Admin · Dashboard')
                        </div>
                    </div>

                    @unless ($isAppShellRequest)
                        @php
                            $adminNotifTotal = $pendingVerifications + $pendingReports;
                        @endphp
                        <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                        <span class="hidden rounded-full border border-neutral-200 bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-700 md:inline-flex">
                            STMIK IN Pekanbaru
                        </span>

                        <x-theme-toggle />

                        {{-- Admin Notification Bell Dropdown --}}
                        <div
                            x-data="{ notifOpen: false }"
                            @keydown.escape.window="notifOpen = false"
                            class="relative"
                        >
                            <button
                                type="button"
                                @click="notifOpen = !notifOpen"
                                @click.outside="notifOpen = false"
                                aria-label="Notifikasi antrean admin"
                                title="Notifikasi antrean"
                                class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                                </svg>
                                <span
                                    x-show="Number(notif.total || 0) > 0"
                                    @if ($adminNotifTotal === 0) style="display: none;" @endif
                                    x-text="adminBadgeText()"
                                    class="absolute -top-1 -right-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-semibold text-white"
                                >
                                    {{ $adminNotifTotal > 99 ? '99+' : $adminNotifTotal }}
                                </span>
                            </button>

                            <div
                                x-show="notifOpen"
                                x-transition
                                style="display: none;"
                                class="fixed inset-x-3 top-16 z-30 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-lg sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-80"
                            >
                                <div class="flex items-center justify-between border-b border-neutral-200 px-4 py-3">
                                    <span class="text-xs font-semibold text-neutral-900">Antrean Operasional</span>
                                    <span
                                        x-show="Number(notif.total || 0) > 0"
                                        @if ($adminNotifTotal === 0) style="display: none;" @endif
                                        x-text="adminHeaderPillText()"
                                        class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                    >
                                        {{ $adminNotifTotal }} perlu ditinjau
                                    </span>
                                </div>

                                <div x-show="Number(notif.total || 0) === 0" @if ($adminNotifTotal > 0) style="display: none;" @endif class="px-4 py-6 text-center">
                                    <p class="text-xs font-medium text-neutral-700">Semua antrean sudah beres</p>
                                    <p class="mt-0.5 text-[11px] text-neutral-500">
                                        Tidak ada verifikasi KTM atau laporan arsip yang menunggu.
                                    </p>
                                </div>

                                <div x-show="Number(notif.total || 0) > 0" @if ($adminNotifTotal === 0) style="display: none;" @endif class="divide-y divide-neutral-100">
                                    <a
                                        x-show="Number(notif.pending_verifications || 0) > 0"
                                        @if ($pendingVerifications === 0) style="display: none;" @endif
                                        href="{{ route('admin.verifications.index') }}"
                                        class="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-neutral-50"
                                    >
                                        <div>
                                            <p class="text-xs font-medium text-neutral-900">Verifikasi Mahasiswa</p>
                                            <p class="mt-0.5 text-[11px] text-neutral-500" x-text="adminVerifSubtext()">
                                                {{ $pendingVerifications }} pendaftar menunggu persetujuan KTM.
                                            </p>
                                        </div>
                                        <span class="shrink-0 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700" x-text="notif.pending_verifications">
                                            {{ $pendingVerifications }}
                                        </span>
                                    </a>

                                    <a
                                        x-show="Number(notif.pending_reports || 0) > 0"
                                        @if ($pendingReports === 0) style="display: none;" @endif
                                        href="{{ route('admin.reports.index') }}"
                                        class="flex items-center justify-between gap-3 px-4 py-3 transition hover:bg-neutral-50"
                                    >
                                        <div>
                                            <p class="text-xs font-medium text-neutral-900">Laporan Arsip Publik</p>
                                            <p class="mt-0.5 text-[11px] text-neutral-500" x-text="adminReportsSubtext()">
                                                {{ $pendingReports }} laporan menunggu keputusan moderasi.
                                            </p>
                                        </div>
                                        <span class="shrink-0 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700" x-text="notif.pending_reports">
                                            {{ $pendingReports }}
                                        </span>
                                    </a>
                                </div>

                                <div class="flex items-center justify-between border-t border-neutral-100 bg-neutral-50 px-4 py-2.5 text-[11px]">
                                    <a href="{{ route('admin.audit-logs.index') }}" class="font-medium text-neutral-700 hover:text-neutral-900">
                                        Audit Log
                                    </a>
                                    <a href="{{ route('admin.settings.index') }}" class="font-medium text-neutral-500 hover:text-neutral-900">
                                        Pengaturan Sistem
                                    </a>
                                </div>
                            </div>
                        </div>

                        <span class="hidden h-5 w-px bg-neutral-200 sm:block" aria-hidden="true"></span>

                        {{-- Compact Admin Account Dropdown --}}
                        <div
                            x-data="{ accountOpen: false }"
                            @keydown.escape.window="accountOpen = false"
                            class="relative"
                        >
                            <button
                                type="button"
                                @click="accountOpen = !accountOpen"
                                @click.outside="accountOpen = false"
                                class="flex items-center gap-2 rounded-lg p-1 pr-2 text-left transition hover:bg-neutral-100"
                                aria-label="Menu akun administrator"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold text-white">
                                    AD
                                </span>
                                <span class="hidden text-xs font-medium text-neutral-800 sm:block">
                                    Admin
                                </span>
                                <svg class="hidden h-3.5 w-3.5 text-neutral-400 sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <div
                                x-show="accountOpen"
                                x-transition
                                style="display: none;"
                                class="absolute right-0 z-30 mt-2 w-56 overflow-hidden rounded-xl border border-neutral-200 bg-white p-1.5 shadow-lg"
                            >
                                <div class="border-b border-neutral-100 px-3 py-2">
                                    <p class="truncate text-xs font-semibold text-neutral-900">{{ $admin?->name }}</p>
                                    <p class="truncate text-[11px] text-neutral-500">{{ $admin?->email }}</p>
                                </div>
                                <div class="py-1">
                                    <a
                                        href="{{ route('admin.settings.index') }}"
                                        class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                    >
                                        Pengaturan Sistem
                                    </a>
                                    <a
                                        href="{{ route('admin.audit-logs.index') }}"
                                        class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                    >
                                        Audit Log Sistem
                                    </a>
                                </div>
                                <div class="border-t border-neutral-100 pt-1">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-medium text-red-600 hover:bg-red-50"
                                        >
                                            Keluar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endunless
                </header>

                <main
                    id="app-main-content"
                    data-app-main
                    data-app-notif="{{ json_encode($adminInitialNotif) }}"
                    class="pwa-main-bottom flex-1 p-3.5 pb-28 sm:p-6 sm:pb-28 lg:p-8"
                >
                    @php
                        $adminFirstName = explode(' ', trim((string) ($admin?->name ?? 'Administrator')))[0] ?: 'Administrator';
                        $isDashboardRoute = request()->routeIs('admin.dashboard');

                        [$bannerTitle, $bannerTrail] = match (true) {
                            $isDashboardRoute => [
                                "Selamat datang, {$adminFirstName}!",
                                [
                                    ['label' => 'STMIK IN Pekanbaru', 'url' => null],
                                    ['label' => 'Dashboard', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.verifications.show') => [
                                'Detail Verifikasi Mahasiswa',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Verifikasi Mahasiswa', 'url' => route('admin.verifications.index')],
                                    ['label' => 'Detail', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.verifications.*') => [
                                'Verifikasi Mahasiswa',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Verifikasi Mahasiswa', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.students.show') => [
                                'Detail Mahasiswa',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Kelola Mahasiswa', 'url' => route('admin.students.index')],
                                    ['label' => 'Detail', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.students.*') => [
                                'Kelola Mahasiswa',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Kelola Mahasiswa', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.master-data.*') => [
                                'Master Data',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Master Data', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.public-archives.*') => [
                                'Arsip Publik',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Arsip Publik', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.reports.show') => [
                                'Detail Laporan Arsip',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Laporan Arsip', 'url' => route('admin.reports.index')],
                                    ['label' => 'Detail', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.reports.*') => [
                                'Laporan Arsip',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Laporan Arsip', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.audit-logs.*') => [
                                'Audit Log',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Audit Log', 'url' => null],
                                ],
                            ],
                            request()->routeIs('admin.settings.*') => [
                                'Pengaturan Sistem',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Pengaturan Sistem', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.archives.show') => [
                                'Detail Arsip',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                    ['label' => 'Arsip Publik', 'url' => route('admin.public-archives.index')],
                                    ['label' => 'Detail', 'url' => null],
                                ],
                            ],
                            default => [
                                'Panel Administrator',
                                [
                                    ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
                                ],
                            ],
                        };
                    @endphp

                    <div class="mx-auto max-w-6xl space-y-4 sm:space-y-6">
                        {{-- Global Dynamic Admin Page Banner (TailwindAdmin BreadcrumbComp / ProfileWelcome style) --}}
                        <section class="admin-welcome-banner relative flex min-h-22 items-center overflow-hidden rounded-2xl border px-4 py-3.5 sm:min-h-26 sm:px-7 sm:py-5">
                            <div class="relative z-10 flex w-full items-center gap-3.5 pr-28 sm:pr-36">
                                @if ($isDashboardRoute)
                                    <span class="welcome-logo-box flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white p-1.5 shadow-xs ring-2 ring-white/80 sm:h-12 sm:w-12 sm:p-2">
                                        <img
                                            src="{{ asset('images/logo-stmik-in.png') }}"
                                            alt="Logo STMIK IN Pekanbaru"
                                            class="h-full w-full object-contain"
                                        >
                                    </span>
                                @endif

                                <div class="min-w-0">
                                    <h1 class="text-base leading-snug font-semibold tracking-tight text-neutral-900 sm:truncate sm:text-xl">
                                        @if ($isDashboardRoute)
                                            <span class="sm:hidden">Halo, {{ $adminFirstName }}!</span>
                                            <span class="hidden sm:inline">{{ $bannerTitle }}</span>
                                        @else
                                            {{ $bannerTitle }}
                                        @endif
                                    </h1>

                                    <ol class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-neutral-600" aria-label="Breadcrumb">
                                        @foreach ($bannerTrail as $crumb)
                                            <li class="inline-flex items-center whitespace-nowrap">
                                                @if (! empty($crumb['url']) && ! $loop->last)
                                                    <a href="{{ $crumb['url'] }}" class="transition hover:text-neutral-900 hover:underline">
                                                        {{ $crumb['label'] }}
                                                    </a>
                                                @else
                                                    <span @if ($loop->last) aria-current="page" @endif>
                                                        {{ $crumb['label'] }}
                                                    </span>
                                                @endif

                                                @if (! $loop->last)
                                                    <span class="ml-2 h-1 w-1 shrink-0 rounded-full bg-neutral-400" aria-hidden="true"></span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            </div>

                            {{-- Right 3D Illustration --}}
                            <div class="pointer-events-none absolute right-2 bottom-0 flex items-end select-none sm:right-4 lg:right-8">
                                <img
                                    src="{{ asset('images/admin-welcome.png') }}"
                                    alt=""
                                    aria-hidden="true"
                                    class="h-18 w-auto object-contain object-bottom sm:h-24 lg:h-26"
                                >
                            </div>
                        </section>

                        @yield('content')
                    </div>
                </main>
            </div>

            @unless ($isAppShellRequest)
                <x-mobile-bottom-nav
                    role="admin"
                    :pending-verifications="$pendingVerifications"
                    :pending-reports="$pendingReports"
                />
            @endunless
        </div>

        @unless ($isAppShellRequest)
            <x-archive-preview-modal />
            <x-confirm-modal />
        @endunless
    </body>
</html>
