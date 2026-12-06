@props([
    'role' => 'student',
    'pendingVerifications' => 0,
    'pendingReports' => 0,
    'unreadReplies' => 0,
])

@php
    $isStudent = $role === 'student';

    $items = $isStudent
        ? [
            [
                'type' => 'link',
                'key' => 'dashboard',
                'label' => 'Beranda',
                'href' => route('student.dashboard'),
                'match' => route('student.dashboard', [], false),
                'exact' => true,
                'active' => request()->routeIs('student.dashboard'),
            ],
            [
                'type' => 'link',
                'key' => 'archives',
                'label' => 'Arsip',
                'href' => route('student.archives.index'),
                'match' => route('student.archives.index', [], false),
                'exact' => false,
                'active' => request()->routeIs('student.archives.*'),
            ],
            [
                'type' => 'fab',
                'key' => 'upload',
                'label' => 'Upload arsip baru',
            ],
            [
                'type' => 'link',
                'key' => 'public',
                'label' => 'Publik',
                'href' => route('student.public-archives.index'),
                'match' => route('student.public-archives.index', [], false),
                'exact' => false,
                'active' => request()->routeIs('student.public-archives.*'),
            ],
            [
                'type' => 'menu',
                'key' => 'menu',
                'label' => 'Menu',
                'match' => implode(',', [
                    route('student.favorites.index', [], false),
                    route('student.trash.index', [], false),
                    route('student.storage.index', [], false),
                    route('student.settings', [], false),
                ]),
                'exact' => false,
                'active' => request()->routeIs('student.favorites.*', 'student.trash.*', 'student.storage.*', 'student.settings*'),
                'badgeExpr' => 'Number(notif.total || 0)',
                'initialBadge' => (int) $unreadReplies,
            ],
        ]
        : [
            [
                'type' => 'link',
                'key' => 'dashboard',
                'label' => 'Beranda',
                'href' => route('admin.dashboard'),
                'match' => route('admin.dashboard', [], false),
                'exact' => true,
                'active' => request()->routeIs('admin.dashboard'),
            ],
            [
                'type' => 'link',
                'key' => 'verifications',
                'label' => 'Verifikasi',
                'href' => route('admin.verifications.index'),
                'match' => route('admin.verifications.index', [], false),
                'exact' => false,
                'active' => request()->routeIs('admin.verifications.*'),
                'badgeExpr' => 'Number(notif.pending_verifications || 0)',
                'initialBadge' => (int) $pendingVerifications,
            ],
            [
                'type' => 'link',
                'key' => 'reports',
                'label' => 'Laporan',
                'href' => route('admin.reports.index'),
                'match' => route('admin.reports.index', [], false),
                'exact' => false,
                'active' => request()->routeIs('admin.reports.*'),
                'badgeExpr' => 'Number(notif.pending_reports || 0)',
                'initialBadge' => (int) $pendingReports,
            ],
            [
                'type' => 'link',
                'key' => 'students',
                'label' => 'Mahasiswa',
                'href' => route('admin.students.index'),
                'match' => route('admin.students.index', [], false),
                'exact' => false,
                'active' => request()->routeIs('admin.students.*'),
            ],
            [
                'type' => 'menu',
                'key' => 'menu',
                'label' => 'Menu',
                'match' => implode(',', [
                    route('admin.master-data.index', [], false),
                    route('admin.public-archives.index', [], false),
                    route('admin.audit-logs.index', [], false),
                    route('admin.settings.index', [], false),
                    '/archives',
                ]),
                'exact' => false,
                'active' => request()->routeIs('admin.master-data.*', 'admin.public-archives.*', 'admin.audit-logs.*', 'admin.settings.*', 'student.archives.show'),
            ],
        ];
@endphp

<nav
    data-app-bottom-nav
    aria-label="Navigasi utama mobile"
    class="pwa-bottom-nav pointer-events-none fixed inset-x-0 bottom-0 z-20 px-3 sm:px-4 lg:hidden"
>
    <div class="bottom-nav-surface pointer-events-auto mx-auto grid h-16 max-w-md grid-cols-5 items-center gap-1 rounded-full border p-1.5 backdrop-blur-xl">
        @foreach ($items as $item)
            @if ($item['type'] === 'fab')
                <div class="flex items-center justify-center">
                    <button
                        type="button"
                        @click="$dispatch('open-upload-modal')"
                        aria-label="{{ $item['label'] }}"
                        title="Upload File"
                        class="bottom-nav-fab inline-flex h-12 w-12 items-center justify-center rounded-full text-white"
                    >
                        <svg class="h-5 w-5 transition-transform duration-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="M12 5v14" />
                        </svg>
                    </button>
                </div>
            @else
                @php
                    $isLink = $item['type'] === 'link';
                    $isMenu = $item['type'] === 'menu';
                    $isActive = (bool) ($item['active'] ?? false);
                    $hasBadge = ! empty($item['badgeExpr']);
                    $initialBadge = (int) ($item['initialBadge'] ?? 0);
                @endphp

                @if ($isLink)
                    <a
                        href="{{ $item['href'] }}"
                        data-spa-nav-item
                        data-nav-match="{{ $item['match'] }}"
                        data-nav-exact="{{ ($item['exact'] ?? false) ? '1' : '0' }}"
                        @class([
                            'bottom-nav-item relative flex h-13 flex-col items-center justify-center gap-0.5 rounded-full px-1 text-[10.5px]',
                            'bottom-nav-active font-semibold' => $isActive,
                            'font-medium text-neutral-500 hover:text-neutral-900' => ! $isActive,
                        ])
                        @if ($isActive) aria-current="page" @endif
                    >
                @else
                    <button
                        type="button"
                        data-spa-menu-item
                        data-nav-match="{{ $item['match'] }}"
                        @click="sidebarOpen = !sidebarOpen"
                        :aria-expanded="sidebarOpen.toString()"
                        @class([
                            'bottom-nav-item relative flex h-13 w-full flex-col items-center justify-center gap-0.5 rounded-full px-1 text-[10.5px]',
                            'bottom-nav-active font-semibold' => $isActive,
                            'font-medium text-neutral-500 hover:text-neutral-900' => ! $isActive,
                        ])
                    >
                @endif
                        <span class="bottom-nav-icon-pill relative">
                            @switch($item['key'])
                                @case('dashboard')
                                    <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                                        <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                                    </svg>
                                    @break

                                @case('archives')
                                    <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                                    </svg>
                                    @break

                                @case('public')
                                    <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10" />
                                        <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                                        <path d="M2 12h20" />
                                    </svg>
                                    @break

                                @case('verifications')
                                    <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <polyline points="16 11 18 13 22 9" />
                                    </svg>
                                    @break

                                @case('reports')
                                    <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" />
                                        <line x1="4" x2="4" y1="22" y2="15" />
                                    </svg>
                                    @break

                                @case('students')
                                    <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                        <circle cx="9" cy="7" r="4" />
                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                    @break

                                @default
                                    <svg
                                        x-show="!sidebarOpen"
                                        class="h-[19px] w-[19px] transition-transform duration-200"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.9"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <line x1="4" x2="20" y1="12" y2="12" />
                                        <line x1="4" x2="20" y1="6" y2="6" />
                                        <line x1="4" x2="20" y1="18" y2="18" />
                                    </svg>
                                    @if ($isMenu)
                                        <svg
                                            x-show="sidebarOpen"
                                            x-cloak
                                            class="h-[19px] w-[19px] transition-transform duration-200"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            aria-hidden="true"
                                        >
                                            <path d="M18 6 6 18" />
                                            <path d="m6 6 12 12" />
                                        </svg>
                                    @endif
                            @endswitch

                            @if ($hasBadge)
                                <span
                                    x-show="{{ $item['badgeExpr'] }} > 0"
                                    @if ($initialBadge === 0) style="display: none;" @endif
                                    x-text="{{ $item['badgeExpr'] }} > 99 ? '99+' : {{ $item['badgeExpr'] }}"
                                    class="bottom-nav-badge-pulse absolute -top-1 -right-2.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[9px] leading-none font-bold text-white"
                                >
                                    {{ $initialBadge > 99 ? '99+' : $initialBadge }}
                                </span>
                            @endif
                        </span>

                        <span class="max-w-full truncate leading-tight">{{ $item['label'] }}</span>
                @if ($isLink)
                    </a>
                @else
                    </button>
                @endif
            @endif
        @endforeach
    </div>
</nav>
