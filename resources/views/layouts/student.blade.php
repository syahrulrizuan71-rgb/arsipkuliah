<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'ARSIPKULIAH'))</title>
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
            $user = $sidebarUser ?? auth()->user();
            $profile = $user?->studentProfile;
            $unreadReportReplies = $sidebarUnreadReportRepliesCount ?? 0;
            $studentInitialNotif = $studentNotifSummary ?? [
                'unread_replies_count' => $unreadReportReplies,
                'moderated_archives_count' => 0,
                'total' => $unreadReportReplies,
                'replies' => [],
                'moderated_archives' => [],
            ];
            $initials = collect(explode(' ', trim($user?->name ?? 'M')))
                ->filter()
                ->take(2)
                ->map(fn (string $part) => strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp

        <div
            x-data="arsipCreateLiveShell({
                role: 'student',
                pollUrl: @js(route('student.notifications.summary')),
                initialNotif: @js($studentInitialNotif),
            })"
            data-app-shell
            data-app-role="student"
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

            {{-- Left Sidebar (w-64 expanded / w-20 collapsed, sticky on desktop) --}}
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
                    <a href="{{ route('student.dashboard') }}" class="flex items-center gap-2.5" title="ARSIPKULIAH — STMIK IN Pekanbaru">
                        <img
                            src="{{ asset('images/logo-stmik-in.png') }}"
                            alt="Logo STMIK IN Pekanbaru"
                            class="h-9 w-9 shrink-0 object-contain"
                        >
                        <div :class="sidebarCollapsed ? 'lg:hidden' : ''">
                            <span class="block text-sm font-semibold leading-none tracking-tight text-neutral-900">
                                {{ config('app.name', 'ARSIPKULIAH') }}
                            </span>
                            <span class="mt-0.5 block text-[11px] leading-none text-neutral-500">
                                STMIK IN Pekanbaru
                            </span>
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

                {{-- Navigation (Max 6 menu items in 2 groups per DESIGN.md) --}}
                <nav
                    data-app-sidebar-nav
                    :class="sidebarCollapsed ? 'lg:px-3 lg:space-y-4' : ''"
                    class="sidebar-scroll flex-1 space-y-4 overflow-y-auto px-4 py-4"
                >
                    <div>
                        <p
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="px-3.5 text-[11px] font-semibold tracking-wider text-neutral-400 uppercase"
                        >
                            Menu Utama
                        </p>
                        <ul :class="sidebarCollapsed ? 'lg:mt-0' : ''" class="mt-2 space-y-1">
                            <li>
                                <a
                                    href="{{ route('student.dashboard') }}"
                                    title="Dashboard"
                                    :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                                    @class([
                                        'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                                        'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('student.dashboard'),
                                        'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('student.dashboard'),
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
                            </li>
                            <li>
                                <a
                                    href="{{ route('student.archives.index') }}"
                                    title="Arsip Saya"
                                    :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                                    @class([
                                        'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                                        'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('student.archives.*'),
                                        'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('student.archives.*'),
                                    ])
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                                    </svg>
                                    <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Arsip Saya</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('student.favorites.index') }}"
                                    title="Favorit"
                                    :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                                    @class([
                                        'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                                        'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('student.favorites.*'),
                                        'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('student.favorites.*'),
                                    ])
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                    </svg>
                                    <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Favorit</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('student.trash.index') }}"
                                    title="Sampah"
                                    :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                                    @class([
                                        'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                                        'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('student.trash.*'),
                                        'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('student.trash.*'),
                                    ])
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 6h18" />
                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                    </svg>
                                    <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Sampah</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <div
                            :class="sidebarCollapsed ? 'lg:block' : 'lg:hidden'"
                            class="mx-2 mb-3 hidden border-t border-neutral-200"
                            aria-hidden="true"
                        ></div>
                        <p
                            :class="sidebarCollapsed ? 'lg:hidden' : ''"
                            class="px-3.5 text-[11px] font-semibold tracking-wider text-neutral-400 uppercase"
                        >
                            Kampus &amp; Akun
                        </p>
                        <ul :class="sidebarCollapsed ? 'lg:mt-0' : ''" class="mt-2 space-y-1">
                            <li>
                                <a
                                    href="{{ route('student.public-archives.index') }}"
                                    title="Arsip Publik"
                                    :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                                    @class([
                                        'sidebar-link flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm',
                                        'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('student.public-archives.*'),
                                        'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('student.public-archives.*'),
                                    ])
                                >
                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10" />
                                        <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                                        <path d="M2 12h20" />
                                    </svg>
                                    <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Arsip Publik</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('student.settings', $unreadReportReplies > 0 ? ['tab' => 'reports'] : []) }}"
                                    title="Pengaturan{{ $unreadReportReplies > 0 ? ' (' . $unreadReportReplies . ' balasan laporan baru)' : '' }}"
                                    :title="studentSettingsTitle()"
                                    :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                                    @class([
                                        'sidebar-link flex items-center justify-between rounded-lg px-3.5 py-2.5 text-sm',
                                        'sidebar-link-active bg-neutral-100 font-medium text-neutral-900' => request()->routeIs('student.settings*'),
                                        'text-neutral-600 hover:bg-neutral-100/80 hover:text-neutral-900' => ! request()->routeIs('student.settings*'),
                                    ])
                                >
                                    <span class="flex items-center gap-3">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''" class="truncate">Pengaturan</span>
                                    </span>

                                    <span
                                        x-show="Number(notif.unread_replies_count || 0) > 0"
                                        @if ($unreadReportReplies === 0) style="display: none;" @endif
                                        :class="sidebarCollapsed ? 'lg:hidden' : ''"
                                        x-text="notif.unread_replies_count"
                                        class="inline-flex min-w-5 items-center justify-center rounded-full border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-700"
                                    >
                                        {{ $unreadReportReplies }}
                                    </span>
                                    <span
                                        x-show="Number(notif.unread_replies_count || 0) > 0"
                                        @if ($unreadReportReplies === 0) style="display: none;" @endif
                                        :class="sidebarCollapsed ? 'lg:block' : 'lg:hidden'"
                                        class="absolute top-2 right-2.5 hidden h-2 w-2 rounded-full bg-amber-500"
                                        aria-hidden="true"
                                    ></span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>

                {{-- Storage Quota Widget (TailwindAdmin soft-blue style, no Upgrade button per DESIGN.md) --}}
                <div :class="sidebarCollapsed ? 'lg:px-3' : ''" class="shrink-0 border-t border-neutral-200 p-3.5">
                    <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="sidebar-storage-card rounded-xl border p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white text-indigo-600 shadow-2xs">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z" />
                                    </svg>
                                </span>
                                <span class="text-xs font-semibold text-neutral-900">Penyimpanan</span>
                            </div>
                            <span class="rounded-full bg-white px-2 py-0.5 text-[11px] font-semibold text-indigo-700 tabular-nums">
                                {{ $sidebarQuota['percentage'] ?? 0 }}%
                            </span>
                        </div>

                        <p class="mt-2 text-[11px] text-neutral-600">
                            <span class="font-medium text-neutral-800">{{ $sidebarQuota['used_formatted'] ?? '0 B' }}</span>
                            dari {{ $sidebarQuota['quota_formatted'] ?? '500 MB' }} terpakai
                        </p>

                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-white">
                            <div
                                class="h-full rounded-full transition-all {{ $sidebarQuota['bar_color'] ?? 'bg-neutral-900' }}"
                                @style(['width: '.($sidebarQuota['percentage'] ?? 0).'%'])
                            ></div>
                        </div>

                        <a
                            href="{{ route('student.storage.index') }}"
                            class="mt-3 flex w-full items-center justify-center rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white shadow-2xs transition hover:bg-neutral-800"
                        >
                            Lihat Detail
                        </a>
                    </div>

                    {{-- Compact Storage Link (Desktop Collapsed Only) --}}
                    <a
                        href="{{ route('student.storage.index') }}"
                        title="Penyimpanan: {{ $sidebarQuota['used_formatted'] ?? '0 B' }} dari {{ $sidebarQuota['quota_formatted'] ?? '500 MB' }} ({{ $sidebarQuota['percentage'] ?? 0 }}%)"
                        :class="sidebarCollapsed ? 'lg:flex' : 'lg:hidden'"
                        class="sidebar-storage-card hidden flex-col items-center justify-center gap-1 rounded-xl border py-2 text-indigo-700 transition hover:opacity-90"
                    >
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z" />
                        </svg>
                        <span class="text-[10px] font-semibold tabular-nums">{{ $sidebarQuota['percentage'] ?? 0 }}%</span>
                    </a>

                    {{-- Profile Card with Dropdown --}}
                    <div x-data="{ menuOpen: false }" class="relative mt-2.5">
                        <button
                            type="button"
                            @click="menuOpen = !menuOpen"
                            @click.outside="menuOpen = false"
                            title="{{ $user?->name }}"
                            :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : ''"
                            class="flex w-full items-center gap-3 rounded-lg p-2 text-left transition hover:bg-neutral-100"
                        >
                            @if ($user?->avatar_path)
                                <img
                                    src="{{ route('student.profile.avatar') }}"
                                    alt="{{ $user->name }}"
                                    class="h-9 w-9 shrink-0 rounded-full border border-neutral-200 object-cover"
                                >
                            @else
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold text-white">
                                    {{ $initials }}
                                </span>
                            @endif

                            <div :class="sidebarCollapsed ? 'lg:hidden' : ''" class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-neutral-900">
                                    {{ $user?->name }}
                                </p>
                                <p class="truncate text-xs text-neutral-500">
                                    {{ $profile?->nim ?? 'Mahasiswa' }}
                                </p>
                            </div>

                            <svg :class="sidebarCollapsed ? 'lg:hidden' : ''" class="h-4 w-4 shrink-0 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m7 15 5 5 5-5" />
                                <path d="m7 9 5-5 5 5" />
                            </svg>
                        </button>

                        <div
                            x-show="menuOpen"
                            x-transition
                            style="display: none;"
                            :class="sidebarCollapsed ? 'lg:right-auto lg:w-48' : ''"
                            class="absolute right-0 bottom-full left-0 mb-2 rounded-xl border border-neutral-200 bg-white p-1.5 shadow-sm"
                        >
                            <a
                                href="{{ route('student.settings') }}"
                                class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                            >
                                Pengaturan Akun
                            </a>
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
            </aside>
            @endunless

            {{-- Main Content Area (No permanent right panel) --}}
            <div class="flex min-w-0 flex-1 flex-col">
                <header data-app-header class="pwa-header-safe sticky top-0 z-20 flex h-14 items-center justify-between gap-2 border-b border-neutral-200 bg-white px-3.5 sm:h-16 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-2.5 sm:gap-3">
                        <a
                            href="{{ route('student.dashboard') }}"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white p-1.5 shadow-2xs lg:hidden"
                            aria-label="Ke beranda {{ config('app.name', 'ARSIPKULIAH') }}"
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
                            @yield('breadcrumb', 'Dashboard')
                        </div>
                    </div>

                    @unless ($isAppShellRequest)
                        <div class="flex shrink-0 items-center gap-1.5 sm:gap-3">
                        <span class="hidden rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 md:inline-flex">
                            Akun Terverifikasi
                        </span>

                        <x-theme-toggle />

                        {{-- Notification Bell Dropdown --}}
                        @php
                            $notifCount = $studentInitialNotif['total'] ?? 0;
                            $firstNameHeader = explode(' ', trim($user?->name ?? 'Mahasiswa'))[0] ?: 'Mahasiswa';
                        @endphp
                        <div
                            x-data="{ notifOpen: false }"
                            @keydown.escape.window="notifOpen = false"
                            class="relative"
                        >
                            <button
                                type="button"
                                @click="notifOpen = !notifOpen"
                                @click.outside="notifOpen = false"
                                aria-label="Notifikasi"
                                title="Notifikasi"
                                class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                                </svg>
                                <span
                                    x-show="Number(notif.total || 0) > 0"
                                    @if ($notifCount === 0) style="display: none;" @endif
                                    x-text="studentBadgeText()"
                                    class="absolute -top-1 -right-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-semibold text-white"
                                >
                                    {{ $notifCount > 9 ? '9+' : $notifCount }}
                                </span>
                            </button>

                            <div
                                x-show="notifOpen"
                                x-transition
                                style="display: none;"
                                class="fixed inset-x-3 top-16 z-30 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-lg sm:absolute sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 sm:w-80"
                            >
                                <div class="flex items-center justify-between border-b border-neutral-200 px-4 py-3">
                                    <span class="text-xs font-semibold text-neutral-900">Notifikasi</span>
                                    <span
                                        x-show="Number(notif.total || 0) > 0"
                                        @if ($notifCount === 0) style="display: none;" @endif
                                        x-text="studentHeaderPillText()"
                                        class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                    >
                                        {{ $notifCount }} baru
                                    </span>
                                </div>

                                <div x-show="Number(notif.total || 0) === 0" @if ($notifCount > 0) style="display: none;" @endif class="px-4 py-6 text-center">
                                    <p class="text-xs font-medium text-neutral-700">Tidak ada notifikasi baru</p>
                                    <p class="mt-0.5 text-[11px] text-neutral-500">
                                        Balasan laporan &amp; info moderasi arsip akan muncul di sini.
                                    </p>
                                </div>

                                <div
                                    x-show="Number(notif.total || 0) > 0"
                                    @if ($notifCount === 0) style="display: none;" @endif
                                    class="max-h-72 divide-y divide-neutral-100 overflow-y-auto"
                                >
                                    <template x-for="replyItem in (notif.replies || [])" :key="'reply-' + replyItem.id">
                                        <a
                                            :href="replyItem.url"
                                            class="block px-4 py-3 transition hover:bg-neutral-50"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-semibold text-amber-700">Balasan Laporan Admin</span>
                                                <span class="text-[10px] text-neutral-400" x-text="replyItem.time_human"></span>
                                            </div>
                                            <p class="mt-0.5 truncate text-xs font-medium text-neutral-900">
                                                Laporan #<span x-text="replyItem.id"></span> · <span x-text="replyItem.status_label"></span>
                                            </p>
                                            <p class="mt-0.5 truncate text-[11px] text-neutral-500" x-text="replyItem.admin_note"></p>
                                        </a>
                                    </template>

                                    <template x-for="modArchive in (notif.moderated_archives || [])" :key="'mod-' + modArchive.uuid">
                                        <a
                                            :href="modArchive.url"
                                            class="block px-4 py-3 transition hover:bg-neutral-50"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span
                                                    :class="modArchive.is_unpublished ? 'text-red-600' : 'text-amber-700'"
                                                    class="text-[11px] font-semibold"
                                                    x-text="modArchive.status_label"
                                                ></span>
                                                <span class="text-[10px] text-neutral-400" x-text="modArchive.time_human"></span>
                                            </div>
                                            <p class="mt-0.5 truncate text-xs font-medium text-neutral-900" x-text="modArchive.title"></p>
                                            <template x-if="modArchive.moderation_note">
                                                <p class="mt-0.5 truncate text-[11px] text-neutral-500" x-text="modArchive.moderation_note"></p>
                                            </template>
                                        </a>
                                    </template>
                                </div>

                                <div class="flex items-center justify-between border-t border-neutral-100 bg-neutral-50 px-4 py-2.5 text-[11px]">
                                    <a href="{{ route('student.settings', ['tab' => 'reports']) }}" class="font-medium text-neutral-700 hover:text-neutral-900">
                                        Laporan Saya
                                    </a>
                                    <a href="{{ route('student.settings', ['tab' => 'activity']) }}" class="font-medium text-neutral-500 hover:text-neutral-900">
                                        Riwayat Aktivitas
                                    </a>
                                </div>
                            </div>
                        </div>

                        <span class="hidden h-5 w-px bg-neutral-200 sm:block" aria-hidden="true"></span>

                        {{-- Compact Top-Bar Account Menu --}}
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
                                aria-label="Menu akun"
                            >
                                @if ($user?->avatar_path)
                                    <img
                                        src="{{ route('student.profile.avatar') }}"
                                        alt="{{ $user->name }}"
                                        class="h-8 w-8 shrink-0 rounded-full border border-neutral-200 object-cover"
                                    >
                                @else
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-neutral-900 text-xs font-semibold text-white">
                                        {{ $initials }}
                                    </span>
                                @endif
                                <span class="hidden max-w-28 truncate text-xs font-medium text-neutral-800 sm:block">
                                    {{ $firstNameHeader }}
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
                                    <p class="truncate text-xs font-semibold text-neutral-900">{{ $user?->name }}</p>
                                    <p class="truncate text-[11px] text-neutral-500">{{ $profile?->nim ?? $user?->email }}</p>
                                </div>
                                <div class="py-1">
                                    <a
                                        href="{{ route('student.settings') }}"
                                        class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                    >
                                        Pengaturan Akun
                                    </a>
                                    <a
                                        href="{{ route('student.storage.index') }}"
                                        class="flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                    >
                                        Detail Penyimpanan
                                    </a>
                                    <a
                                        href="{{ route('student.settings', ['tab' => 'reports']) }}"
                                        class="flex items-center justify-between rounded-lg px-3 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                    >
                                        <span>Laporan Saya</span>
                                        @if ($unreadReportReplies > 0)
                                            <span class="rounded-full bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">
                                                {{ $unreadReportReplies }}
                                            </span>
                                        @endif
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
                    data-app-notif="{{ json_encode($studentInitialNotif) }}"
                    class="pwa-main-bottom flex-1 p-3.5 pb-28 sm:p-6 sm:pb-28 lg:p-8"
                >
                    @php
                        $studentFirstName = explode(' ', trim((string) ($user?->name ?? 'Mahasiswa')))[0] ?: 'Mahasiswa';
                        $isStudentDashboard = request()->routeIs('student.dashboard');
                        $studentBannerIllustration = $profile?->gender === 'female'
                            ? asset('images/student-welcome-female.png')
                            : asset('images/student-welcome-male.png');

                        $dashboardTrail = [
                            ['label' => $profile?->study_program ?? 'STMIK IN Pekanbaru', 'url' => null],
                        ];
                        if ($profile?->cohort_year) {
                            $dashboardTrail[] = ['label' => 'Angkatan ' . $profile->cohort_year, 'url' => null];
                        } else {
                            $dashboardTrail[] = ['label' => 'Dashboard', 'url' => null];
                        }

                        [$bannerTitle, $bannerTrail] = match (true) {
                            $isStudentDashboard => [
                                "Halo, {$studentFirstName}!",
                                $dashboardTrail,
                            ],
                            request()->routeIs('student.archives.edit') => [
                                'Edit Arsip',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Arsip Saya', 'url' => route('student.archives.index')],
                                    ['label' => 'Edit', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.archives.show') => [
                                'Detail Arsip',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Arsip Saya', 'url' => route('student.archives.index')],
                                    ['label' => 'Detail', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.archives.*') => [
                                'Arsip Saya',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Arsip Saya', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.favorites.*') => [
                                'Favorit',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Favorit', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.trash.*') => [
                                'Sampah',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Sampah', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.public-archives.*') => [
                                'Arsip Publik',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Arsip Publik', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.storage.*') => [
                                'Detail Storage',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Detail Storage', 'url' => null],
                                ],
                            ],
                            request()->routeIs('student.settings*') => [
                                'Pengaturan Akun',
                                [
                                    ['label' => 'Dashboard', 'url' => route('student.dashboard')],
                                    ['label' => 'Pengaturan', 'url' => null],
                                ],
                            ],
                            default => [
                                'Dashboard',
                                [
                                    ['label' => 'STMIK IN Pekanbaru', 'url' => null],
                                ],
                            ],
                        };
                    @endphp

                    <div class="mx-auto max-w-6xl space-y-4 sm:space-y-6">
                        {{-- Global Dynamic Student Page Banner (Gender-aware 3D Student Illustration) --}}
                        <section class="admin-welcome-banner relative flex min-h-22 items-center overflow-hidden rounded-2xl border px-4 py-3.5 sm:min-h-26 sm:px-7 sm:py-5">
                            <div class="relative z-10 flex w-full flex-col items-start gap-2.5 pr-28 sm:flex-row sm:items-center sm:justify-between sm:gap-3 sm:pr-44 lg:pr-52">
                                <div class="flex min-w-0 items-center gap-3.5">
                                    @if ($isStudentDashboard)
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
                                            {{ $bannerTitle }}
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

                                @hasSection('banner_actions')
                                    <div class="flex shrink-0 items-center gap-2">
                                        @yield('banner_actions')
                                    </div>
                                @endif
                            </div>

                            {{-- Right 3D Student Illustration (Male / Female based on profile gender) --}}
                            <div class="pointer-events-none absolute top-2 right-2 bottom-0 flex items-end select-none sm:right-4 lg:right-7">
                                <img
                                    src="{{ $studentBannerIllustration }}"
                                    alt=""
                                    aria-hidden="true"
                                    class="max-h-18 w-auto object-contain object-bottom sm:max-h-full"
                                >
                            </div>
                        </section>

                        @yield('content')
                    </div>
                </main>
            </div>

            @unless ($isAppShellRequest)
                <x-mobile-bottom-nav
                    role="student"
                    :unread-replies="$studentInitialNotif['total'] ?? 0"
                />
            @endunless
        </div>

        @unless ($isAppShellRequest)
            <x-upload-archive-modal
                :categories="$uploadCategories"
                :subjects="$uploadSubjects"
                :semesters="$uploadSemesters"
            />
            <x-archive-preview-modal />
            <x-confirm-modal />
        @endunless
    </body>
</html>
