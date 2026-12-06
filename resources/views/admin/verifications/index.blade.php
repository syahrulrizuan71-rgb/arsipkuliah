@extends('layouts.admin')

@section('title', 'Verifikasi Mahasiswa — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Verifikasi Mahasiswa')

@section('content')
    @php
        $segmentedTabs = collect([
            'pending' => ['label' => 'Menunggu', 'count' => $counts['pending'] ?? 0],
            'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected'] ?? 0],
            'active' => ['label' => 'Aktif', 'count' => $counts['active'] ?? 0],
        ])->map(fn (array $info, string $key): array => [
            'label' => $info['label'],
            'count' => $info['count'],
            'url' => route('admin.verifications.index', ['status' => $key, 'search' => $search]),
            'active' => $status === $key,
        ])->values()->all();
    @endphp

    <div class="space-y-4 sm:space-y-6">
        {{-- Status Tabs & Single Search Input --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <x-segmented-tabs :items="$segmentedTabs" />

            <form method="GET" action="{{ route('admin.verifications.index') }}" data-live-search-form class="flex w-full items-center gap-2 md:w-auto">
                <input type="hidden" name="status" value="{{ $status }}">
                <div class="relative min-w-0 flex-1 md:w-64">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        autocomplete="off"
                        placeholder="Cari nama, NIM, prodi, atau email..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-2 pr-3 pl-9 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >
                </div>
                <button
                    type="submit"
                    class="hidden rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 md:inline-flex"
                >
                    Cari
                </button>
            </form>
        </div>

        {{-- Listing --}}
        <section data-live-search-results class="rounded-xl border border-neutral-200 bg-white">
            @if ($profiles->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-sm font-medium text-neutral-700">Tidak ada data pendaftar</p>
                    <p class="mt-1 text-xs text-neutral-500">
                        Belum ada mahasiswa pada filter status ini.
                    </p>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Mahasiswa</th>
                                <th class="px-6 py-3">NIM</th>
                                <th class="px-6 py-3">Prodi &amp; Angkatan</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($profiles as $profile)
                                <tr>
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-neutral-900">{{ $profile->user->name }}</p>
                                        <p class="text-xs text-neutral-500">{{ $profile->user->email }}</p>
                                    </td>
                                    <td class="px-6 py-4 font-mono text-xs text-neutral-700">{{ $profile->nim }}</td>
                                    <td class="px-6 py-4 text-neutral-700">
                                        {{ $profile->study_program }}
                                        <span class="block text-xs text-neutral-500">Angkatan {{ $profile->cohort_year }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        @php
                                            $badgeClass = match ($profile->user->status) {
                                                \App\Enums\UserStatus::Active => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                                \App\Enums\UserStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
                                                \App\Enums\UserStatus::Rejected => 'border-red-200 bg-red-50 text-red-700',
                                                default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
                                            };
                                        @endphp
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                            {{ $profile->user->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a
                                            href="{{ route('admin.verifications.show', $profile) }}"
                                            class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                        >
                                            Detail &amp; KTM
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($profiles as $profile)
                        <div class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-neutral-900">{{ $profile->user->name }}</p>
                                    <p class="text-xs text-neutral-500">{{ $profile->nim }} · {{ $profile->study_program }} ({{ $profile->cohort_year }})</p>
                                </div>
                                <a
                                    href="{{ route('admin.verifications.show', $profile) }}"
                                    class="shrink-0 rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700"
                                >
                                    Tinjau
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($profiles->hasPages())
                    <div class="border-t border-neutral-200 px-6 py-3">
                        {{ $profiles->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
