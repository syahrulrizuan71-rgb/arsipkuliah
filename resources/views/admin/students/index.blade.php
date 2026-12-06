@extends('layouts.admin')

@section('title', 'Kelola Mahasiswa — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Kelola Mahasiswa')

@section('content')
    @php
        $hasActiveFilters = $filters['q'] !== '' || $filters['status'] !== 'all' || $filters['study_program'] !== '';
        $secondaryFilterCount = ($filters['status'] !== 'all' ? 1 : 0) + ($filters['study_program'] !== '' ? 1 : 0);
    @endphp

    <div class="space-y-4 sm:space-y-6">
        {{-- Compact Collapsible Filter Toolbar --}}
        <form
            method="GET"
            action="{{ route('admin.students.index') }}"
            data-live-search-form
            x-data="{ filtersOpen: false }"
            class="grid grid-cols-1 gap-2.5 rounded-xl border border-neutral-200 bg-white p-2.5 sm:p-3.5 md:grid-cols-12"
        >
            <div class="flex items-center gap-2 md:col-span-5">
                <div class="relative min-w-0 flex-1">
                    <label for="student_q" class="sr-only">Cari nama, NIM, prodi, atau email</label>
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </span>
                    <input
                        id="student_q"
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        autocomplete="off"
                        placeholder="Cari nama, NIM, prodi, atau email..."
                        class="block w-full rounded-lg border border-neutral-200 bg-white py-2 pr-3 pl-9 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >
                </div>

                <button
                    type="button"
                    @click="filtersOpen = !filtersOpen"
                    :aria-expanded="filtersOpen.toString()"
                    :class="filtersOpen || {{ $secondaryFilterCount }} > 0
                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                        : 'border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-50'"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border px-3 py-2 text-xs font-medium transition md:hidden"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
                    </svg>
                    <span>Filter</span>
                    @if ($secondaryFilterCount > 0)
                        <span class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-neutral-900 px-1 text-[10px] font-semibold text-white">
                            {{ $secondaryFilterCount }}
                        </span>
                    @endif
                </button>
            </div>

            <div
                :class="filtersOpen ? 'grid' : 'hidden md:grid'"
                class="grid-cols-1 gap-2 sm:grid-cols-2 md:col-span-6 md:gap-2.5"
            >
                <div>
                    <label for="student_status" class="sr-only">Filter Status</label>
                    <select
                        id="student_status"
                        name="status"
                        onchange="this.form.submit()"
                        class="block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                    >
                        <option value="all" @selected($filters['status'] === 'all')>Semua Status</option>
                        <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                        <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                        <option value="pending" @selected($filters['status'] === 'pending')>Menunggu Verifikasi</option>
                        <option value="rejected" @selected($filters['status'] === 'rejected')>Ditolak</option>
                    </select>
                </div>

                <div>
                    <label for="student_prodi" class="sr-only">Filter Program Studi</label>
                    <select
                        id="student_prodi"
                        name="study_program"
                        onchange="this.form.submit()"
                        class="block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-700 focus:border-neutral-900 focus:outline-none"
                    >
                        <option value="">Semua Prodi</option>
                        @foreach ($studyPrograms as $program)
                            <option value="{{ $program }}" @selected($filters['study_program'] === $program)>
                                {{ $program }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="hidden items-center md:col-span-1 md:flex">
                <button
                    type="submit"
                    class="w-full rounded-lg bg-neutral-900 px-3 py-2 text-xs font-medium text-white transition hover:bg-neutral-800"
                >
                    Cari
                </button>
            </div>
        </form>

        <div data-live-search-results class="space-y-4">
        @if ($hasActiveFilters)
            <div class="flex items-center justify-between text-xs text-neutral-500">
                <span>Menampilkan {{ $students->total() }} mahasiswa sesuai filter.</span>
                <a href="{{ route('admin.students.index') }}" class="font-medium text-neutral-700 underline underline-offset-4 hover:text-neutral-900">
                    Reset filter
                </a>
            </div>
        @endif

        <section class="rounded-xl border border-neutral-200 bg-white">
            @if ($students->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Tidak ada data mahasiswa</p>
                    <p class="mt-1 text-xs text-neutral-500">Belum ada mahasiswa yang cocok dengan filter pencarian.</p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-4 py-3">NIM &amp; Prodi</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Pemakaian Kuota</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($students as $student)
                                @php
                                    $quota = $student->storageQuota;
                                    $used = $quota?->used_bytes ?? 0;
                                    $limit = $quota?->quota_bytes ?? 524288000;
                                    $pct = $limit > 0 ? min(100, (int) round(($used / $limit) * 100)) : 0;
                                    $badgeClass = match ($student->status) {
                                        \App\Enums\UserStatus::Active => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                        \App\Enums\UserStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
                                        \App\Enums\UserStatus::Rejected => 'border-red-200 bg-red-50 text-red-700',
                                        default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
                                    };
                                @endphp
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="px-6 py-3.5">
                                        <p class="font-medium text-neutral-900">{{ $student->name }}</p>
                                        <p class="text-xs text-neutral-500">{{ $student->email }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="font-mono text-xs text-neutral-800">{{ $student->studentProfile?->nim ?? '-' }}</p>
                                        <p class="text-xs text-neutral-500">
                                            {{ $student->studentProfile?->study_program ?? '-' }}
                                            @if ($student->studentProfile?->cohort_year)
                                                · {{ $student->studentProfile->cohort_year }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                            {{ $student->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if ($quota)
                                            <p class="text-xs text-neutral-700">
                                                {{ \App\Support\ByteFormatter::format($used) }} / {{ \App\Support\ByteFormatter::format($limit) }}
                                            </p>
                                            <div class="mt-1.5 h-1.5 w-32 overflow-hidden rounded-full bg-neutral-100">
                                                <div
                                                    @class([
                                                        'h-full rounded-full',
                                                        'bg-red-500' => $pct > 95,
                                                        'bg-amber-500' => $pct > 80 && $pct <= 95,
                                                        'bg-neutral-900' => $pct <= 80,
                                                    ])
                                                    @style(['width: '.$pct.'%'])
                                                ></div>
                                            </div>
                                        @else
                                            <span class="text-xs text-neutral-400">Belum diinisialisasi</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <a
                                            href="{{ route('admin.students.show', $student) }}"
                                            class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                        >
                                            Kelola
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Vertical Cards --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($students as $student)
                        @php
                            $quota = $student->storageQuota;
                            $badgeClass = match ($student->status) {
                                \App\Enums\UserStatus::Active => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                \App\Enums\UserStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
                                \App\Enums\UserStatus::Rejected => 'border-red-200 bg-red-50 text-red-700',
                                default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
                            };
                        @endphp
                        <div class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-neutral-900">{{ $student->name }}</p>
                                    <p class="text-xs text-neutral-500">
                                        {{ $student->studentProfile?->nim ?? '-' }} · {{ $student->studentProfile?->study_program ?? '-' }}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full border px-2 py-0.5 text-[11px] font-medium {{ $badgeClass }}">
                                    {{ $student->status->label() }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-neutral-500">
                                    @if ($quota)
                                        Kuota: {{ \App\Support\ByteFormatter::format($quota->used_bytes) }} / {{ \App\Support\ByteFormatter::format($quota->quota_bytes) }}
                                    @else
                                        Kuota belum aktif
                                    @endif
                                </span>
                                <a href="{{ route('admin.students.show', $student) }}" class="font-medium text-neutral-900 underline underline-offset-4">
                                    Kelola
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($students->hasPages())
                    <div class="border-t border-neutral-200 px-6 py-3">
                        {{ $students->links() }}
                    </div>
                @endif
            @endif
        </section>
        </div>
    </div>
@endsection
