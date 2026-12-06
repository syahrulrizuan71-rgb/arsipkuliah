@extends('layouts.admin')

@section('title', 'Dashboard Admin — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Dashboard')

@section('content')
    <div class="space-y-4 sm:space-y-6">
        {{-- 4 Compact KPI Cards (2x2 on Mobile, 4-col on Desktop) --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            {{-- Card 1: Pending Verifications --}}
            <a
                href="{{ route('admin.verifications.index') }}"
                class="group min-w-0 rounded-2xl border border-neutral-200 bg-white p-3.5 transition duration-150 hover:-translate-y-0.5 hover:border-amber-200 hover:shadow-sm sm:p-5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-neutral-500">Verifikasi</p>
                        <p class="mt-1.5 text-xl font-semibold tracking-tight text-neutral-900 tabular-nums sm:mt-2 sm:text-2xl">
                            {{ $pendingVerificationsCount }}
                        </p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-200/70 sm:h-10 sm:w-10">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <polyline points="16 11 18 13 22 9" />
                        </svg>
                    </span>
                </div>
            </a>

            {{-- Card 2: Active Students --}}
            <a
                href="{{ route('admin.students.index') }}"
                class="group min-w-0 rounded-2xl border border-neutral-200 bg-white p-3.5 transition duration-150 hover:-translate-y-0.5 hover:border-emerald-200 hover:shadow-sm sm:p-5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-neutral-500">Mahasiswa Aktif</p>
                        <p class="mt-1.5 text-xl font-semibold tracking-tight text-neutral-900 tabular-nums sm:mt-2 sm:text-2xl">
                            {{ $activeStudentsCount }}
                        </p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200/70 sm:h-10 sm:w-10">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </span>
                </div>
            </a>

            {{-- Card 3: Total Used Storage --}}
            <a
                href="{{ route('admin.settings.index') }}"
                class="group min-w-0 rounded-2xl border border-neutral-200 bg-white p-3.5 transition duration-150 hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-sm sm:p-5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-neutral-500">Storage</p>
                        <p class="mt-1.5 truncate text-xl font-semibold tracking-tight text-neutral-900 tabular-nums sm:mt-2 sm:text-2xl">
                            {{ $totalUsedStorageFormatted }}
                        </p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-indigo-200/70 sm:h-10 sm:w-10">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <ellipse cx="12" cy="5" rx="9" ry="3" />
                            <path d="M3 5v14a9 3 0 0 0 18 0V5" />
                            <path d="M3 12a9 3 0 0 0 18 0" />
                        </svg>
                    </span>
                </div>
                <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-neutral-100">
                    <div
                        class="h-full rounded-full bg-indigo-500"
                        @style(['width: ' . $storageUsagePercent . '%'])
                    ></div>
                </div>
            </a>

            {{-- Card 4: Pending Reports --}}
            <a
                href="{{ route('admin.reports.index') }}"
                class="group min-w-0 rounded-2xl border border-neutral-200 bg-white p-3.5 transition duration-150 hover:-translate-y-0.5 hover:border-rose-200 hover:shadow-sm sm:p-5"
            >
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-neutral-500">Laporan</p>
                        <p class="mt-1.5 text-xl font-semibold tracking-tight text-neutral-900 tabular-nums sm:mt-2 sm:text-2xl">
                            {{ $pendingReportsCount }}
                        </p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-200/70 sm:h-10 sm:w-10">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" />
                            <line x1="4" x2="4" y1="22" y2="15" />
                        </svg>
                    </span>
                </div>
            </a>
        </div>

        {{-- Interactive Analytics Charts Row --}}
        <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-12">
            {{-- Left: 6-Month Archive Upload Trend --}}
            <section class="min-w-0 overflow-hidden rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 lg:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-neutral-900">Tren Unggahan (6 Bulan)</h2>

                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-0.5 font-medium text-indigo-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                            Publik: {{ $publicArchivesCount }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 font-medium text-sky-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-sky-400"></span>
                            Privat: {{ $privateArchivesCount }}
                        </span>
                    </div>
                </div>

                <div
                    class="mt-3 min-h-60 w-full sm:min-h-66"
                    data-admin-upload-chart='@json($uploadTrendChart)'
                ></div>
            </section>

            {{-- Right: Category Distribution Donut --}}
            <section class="flex min-w-0 flex-col justify-between overflow-hidden rounded-2xl border border-neutral-200 bg-white p-4 sm:p-6 lg:col-span-4">
                <h2 class="text-sm font-semibold text-neutral-900">Kategori Arsip</h2>

                @if ($totalArchivesCount === 0)
                    <div class="my-6 flex flex-col items-center justify-center rounded-xl border border-dashed border-neutral-200 bg-neutral-50/70 px-4 py-8 text-center">
                        <p class="text-xs font-medium text-neutral-600">Belum ada arsip</p>
                    </div>
                @else
                    <div
                        class="my-2 flex items-center justify-center"
                        data-admin-category-chart='@json($categoryDistribution)'
                    ></div>
                @endif

                <ul class="grid grid-cols-2 gap-x-4 gap-y-2 border-t border-neutral-100 pt-3 text-xs sm:grid-cols-1">
                    @foreach ($categoryDistribution as $item)
                        <li class="flex items-center justify-between gap-2">
                            <span class="flex min-w-0 items-center gap-2 text-neutral-600">
                                <span
                                    class="h-2.5 w-2.5 shrink-0 rounded-full"
                                    @style(['background-color: ' . $item['color']])
                                ></span>
                                <span class="truncate">{{ $item['name'] }}</span>
                            </span>
                            <span class="shrink-0 font-medium text-neutral-900 tabular-nums">{{ $item['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Quick Table 1: Latest 5 Pending Student Verifications --}}
        <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-neutral-200 px-4 py-3.5 sm:px-6 sm:py-4">
                <h2 class="truncate text-sm font-semibold text-neutral-900">Antrean Verifikasi Terbaru</h2>
                <a href="{{ route('admin.verifications.index') }}" class="shrink-0 text-xs font-medium text-neutral-700 underline underline-offset-4 hover:text-neutral-900">
                    Lihat semua
                </a>
            </div>

            @if ($recentPendingProfiles->isEmpty())
                <div class="px-4 py-7 text-center text-xs text-neutral-500">
                    Tidak ada antrean verifikasi.
                </div>
            @else
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-6 py-3">NIM</th>
                                <th class="px-6 py-3">Program Studi</th>
                                <th class="px-6 py-3">Tanggal Daftar</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($recentPendingProfiles as $profile)
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="px-6 py-3.5">
                                        <p class="font-medium text-neutral-900">{{ $profile->user->name }}</p>
                                        <p class="text-xs text-neutral-500">{{ $profile->user->email }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 font-mono text-xs text-neutral-700">{{ $profile->nim }}</td>
                                    <td class="px-6 py-3.5 text-neutral-700">
                                        {{ $profile->study_program }}
                                        <span class="block text-xs text-neutral-500">Angkatan {{ $profile->cohort_year }}</span>
                                    </td>
                                    <td class="px-6 py-3.5 text-xs text-neutral-500">
                                        {{ $profile->created_at?->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <a
                                            href="{{ route('admin.verifications.show', $profile) }}"
                                            class="inline-flex items-center rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-neutral-800"
                                        >
                                            Tinjau
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($recentPendingProfiles as $profile)
                        <div class="flex items-center justify-between gap-3 p-4">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-neutral-900">{{ $profile->user->name }}</p>
                                <p class="truncate text-xs text-neutral-500">{{ $profile->nim }} · {{ $profile->study_program }}</p>
                            </div>
                            <a
                                href="{{ route('admin.verifications.show', $profile) }}"
                                class="shrink-0 rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white"
                            >
                                Tinjau
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Quick Table 2: Latest 5 Pending Archive Reports --}}
        <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white">
            <div class="flex items-center justify-between gap-3 border-b border-neutral-200 px-4 py-3.5 sm:px-6 sm:py-4">
                <h2 class="truncate text-sm font-semibold text-neutral-900">Laporan Arsip Terbaru</h2>
                <a href="{{ route('admin.reports.index') }}" class="shrink-0 text-xs font-medium text-neutral-700 underline underline-offset-4 hover:text-neutral-900">
                    Lihat semua
                </a>
            </div>

            @if ($recentPendingReports->isEmpty())
                <div class="px-4 py-7 text-center text-xs text-neutral-500">
                    Tidak ada laporan menunggu.
                </div>
            @else
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Arsip Dilaporkan</th>
                                <th class="px-6 py-3">Alasan</th>
                                <th class="px-6 py-3">Pelapor</th>
                                <th class="px-6 py-3">Waktu</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($recentPendingReports as $report)
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="max-w-xs px-6 py-3.5">
                                        <p class="truncate font-medium text-neutral-900">{{ $report->archive?->title ?? 'Arsip dihapus' }}</p>
                                        <p class="text-xs text-neutral-500">Pemilik: {{ $report->archive?->user?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                            {{ \App\Services\ModerationService::REASON_LABELS[$report->reason_category] ?? $report->reason_category }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5 text-xs text-neutral-700">
                                        {{ $report->reporter?->name ?? 'Akun dihapus' }}
                                    </td>
                                    <td class="px-6 py-3.5 text-xs text-neutral-500">
                                        {{ $report->created_at?->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <a
                                            href="{{ route('admin.reports.show', $report) }}"
                                            class="inline-flex items-center rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-neutral-800"
                                        >
                                            Tinjau
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($recentPendingReports as $report)
                        <div class="flex items-center justify-between gap-3 p-4">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-neutral-900">{{ $report->archive?->title ?? 'Arsip dihapus' }}</p>
                                <p class="truncate text-xs text-neutral-500">
                                    {{ \App\Services\ModerationService::REASON_LABELS[$report->reason_category] ?? $report->reason_category }}
                                    · {{ $report->created_at?->format('d M Y') }}
                                </p>
                            </div>
                            <a
                                href="{{ route('admin.reports.show', $report) }}"
                                class="shrink-0 rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white"
                            >
                                Tinjau
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
