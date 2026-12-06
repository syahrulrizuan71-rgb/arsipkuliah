@extends('layouts.student')

@section('title', 'Favorit — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Dashboard / Favorit')

@section('content')
    @php
        $hasActiveFilters = $filters['q'] !== '' || $filters['category_id'] !== null;
    @endphp

    <div x-data class="space-y-4 sm:space-y-6">
        {{-- Category Tabs & 1 Search Box --}}
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <x-archive-category-tabs
                route-name="student.favorites.index"
                :categories="$categories"
                :filters="$filters"
            />

            <form method="GET" action="{{ route('student.favorites.index') }}" data-live-search-form class="flex w-full items-center gap-2 md:w-auto md:shrink-0">
                @if ($filters['category_id'] !== null)
                    <input type="hidden" name="category_id" value="{{ $filters['category_id'] }}">
                @endif
                <div class="relative min-w-0 flex-1 md:w-60">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400" aria-hidden="true">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $filters['q'] }}"
                        autocomplete="off"
                        placeholder="Cari di Favorit..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-2 pr-3 pl-9 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >
                </div>
                <button
                    type="submit"
                    class="hidden rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 md:inline-flex"
                >
                    Cari
                </button>
            </form>
        </div>

        {{-- Favorites Listing --}}
        <section data-live-search-results class="rounded-xl border border-neutral-200 bg-white">
            @if ($archives->isEmpty())
                <div class="p-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-100 text-neutral-500">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                        </svg>
                    </div>
                    <h2 class="mt-3 text-sm font-semibold text-neutral-900">
                        @if ($hasAnyFavorites)
                            Tidak ada arsip favorit yang cocok
                        @else
                            Belum ada arsip favorit
                        @endif
                    </h2>
                    <p class="mt-1 text-xs text-neutral-500">
                        @if ($hasAnyFavorites)
                            Coba ubah kata kunci pencarian atau filter kategori.
                        @else
                            Tandai arsip penting milik Anda atau arsip publik mahasiswa lain agar mudah diakses kembali.
                        @endif
                    </p>
                    <div class="mt-4">
                        @if ($hasAnyFavorites)
                            <a
                                href="{{ route('student.favorites.index') }}"
                                data-live-filter-reset
                                class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                            >
                                Reset Filter
                            </a>
                        @else
                            <a
                                href="{{ route('student.public-archives.index') }}"
                                class="inline-flex items-center rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800"
                            >
                                Jelajahi Arsip Publik
                            </a>
                        @endif
                    </div>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Judul Arsip</th>
                                <th class="px-4 py-3">Mata Kuliah &amp; Semester</th>
                                <th class="px-4 py-3">Pemilik &amp; Visibilitas</th>
                                <th class="px-4 py-3">Ukuran &amp; Tanggal</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($archives as $archive)
                                @php
                                    $isOwner = $archive->user_id === auth()->id();
                                    $canDownload = $isOwner || $archive->allow_download;
                                    $ownerProfile = $archive->user?->studentProfile;
                                @endphp
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="max-w-xs px-6 py-3.5">
                                        <button
                                            type="button"
                                            @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                            class="flex w-full items-center gap-3 text-left"
                                        >
                                            <x-file-icon :extension="$archive->extension" size="h-5 w-5" />
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-neutral-900 hover:underline">
                                                    {{ $archive->title }}
                                                </p>
                                                <p class="truncate text-xs text-neutral-500">
                                                    {{ $archive->category?->name ?? '-' }} · {{ strtoupper($archive->extension) }}
                                                </p>
                                            </div>
                                        </button>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <p class="text-sm text-neutral-800">
                                            {{ $archive->subject?->name ?? $archive->custom_subject_name }}
                                        </p>
                                        <p class="text-xs text-neutral-500">
                                            {{ $archive->semester?->name }} · {{ $archive->academic_year }}
                                        </p>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        @if ($isOwner)
                                            <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-700">
                                                Milik Anda · {{ $archive->visibility->label() }}
                                            </span>
                                        @else
                                            <p class="text-sm text-neutral-800">{{ $archive->user?->name ?? '-' }}</p>
                                            @if ($ownerProfile)
                                                <p class="text-xs text-neutral-500">
                                                    {{ $ownerProfile->study_program }} · {{ $ownerProfile->cohort_year }}
                                                </p>
                                            @endif
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <p class="text-sm text-neutral-700">{{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}</p>
                                        <p class="text-xs text-neutral-500">{{ $archive->created_at?->format('d M Y') }}</p>
                                    </td>

                                    <td class="px-6 py-3.5 text-right">
                                        <div
                                            x-data="{
                                                async copyLink(url) {
                                                    const ok = await window.arsipCopyText(url);
                                                    this.$dispatch('notify', ok
                                                        ? { message: 'Link arsip berhasil disalin' }
                                                        : { message: 'Gagal menyalin link arsip.', type: 'error' }
                                                    );
                                                }
                                            }"
                                            class="inline-flex items-center justify-end gap-1.5"
                                        >
                                            @if ($canDownload)
                                                <a
                                                    href="{{ route('student.archives.download', $archive) }}"
                                                    title="Unduh file"
                                                    class="inline-flex items-center justify-center rounded-lg border border-neutral-200 bg-white p-1.5 text-neutral-600 transition hover:bg-neutral-50 hover:text-neutral-900"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                                        <polyline points="7 10 12 15 17 10" />
                                                        <line x1="12" x2="12" y1="15" y2="3" />
                                                    </svg>
                                                    <span class="sr-only">Unduh</span>
                                                </a>
                                            @else
                                                <span class="rounded-md border border-neutral-200 bg-neutral-50 px-2 py-1 text-[11px] font-medium text-neutral-500">
                                                    Lihat saja
                                                </span>
                                            @endif

                                            <button
                                                type="button"
                                                @click="copyLink(@js(route('student.archives.show', $archive)))"
                                                title="Salin link arsip"
                                                class="inline-flex items-center justify-center rounded-lg border border-neutral-200 bg-white p-1.5 text-neutral-600 transition hover:bg-neutral-50 hover:text-neutral-900"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
                                                    <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
                                                </svg>
                                                <span class="sr-only">Salin Link</span>
                                            </button>

                                            <x-favorite-button
                                                :url="route('student.archives.favorite.toggle', $archive)"
                                                :favorited="true"
                                                :reloadOnUnfavorite="true"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Vertical Cards --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($archives as $archive)
                        @php
                            $isOwner = $archive->user_id === auth()->id();
                            $canDownload = $isOwner || $archive->allow_download;
                        @endphp
                        <div class="space-y-3 p-3.5 sm:p-4">
                            <div class="flex items-start gap-3">
                                <x-file-icon :extension="$archive->extension" size="h-6 w-6 mt-0.5" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <button
                                            type="button"
                                            @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                            class="min-w-0 flex-1 truncate text-left text-sm font-semibold text-neutral-900"
                                        >
                                            {{ $archive->title }}
                                        </button>
                                        @if ($isOwner)
                                            <span class="shrink-0 rounded-full border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-[10px] font-medium text-neutral-600">
                                                Milik Anda
                                            </span>
                                        @else
                                            <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700">
                                                Publik
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-neutral-600">
                                        {{ $isOwner ? 'Milik Anda' : ($archive->user?->name ?? '-') }} · {{ $archive->subject?->name ?? $archive->custom_subject_name }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-neutral-400">
                                        {{ strtoupper($archive->extension) }} · {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }} · {{ $archive->created_at?->format('d M Y') }}
                                    </p>
                                </div>
                            </div>

                            <div
                                x-data="{
                                    menuOpen: false,
                                    async copyLink(url) {
                                        const ok = await window.arsipCopyText(url);
                                        this.$dispatch('notify', ok
                                            ? { message: 'Link arsip berhasil disalin' }
                                            : { message: 'Gagal menyalin link arsip.', type: 'error' }
                                        );
                                        this.menuOpen = false;
                                    }
                                }"
                                class="relative flex items-center justify-between gap-2 border-t border-neutral-100 pt-2.5 text-xs"
                            >
                                <div class="flex items-center gap-1.5">
                                    <x-favorite-button
                                        :url="route('student.archives.favorite.toggle', $archive)"
                                        :favorited="true"
                                        :reloadOnUnfavorite="true"
                                    />
                                    <button
                                        type="button"
                                        @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900"
                                    >
                                        Detail
                                    </button>
                                    @if ($canDownload)
                                        <a
                                            href="{{ route('student.archives.download', $archive) }}"
                                            class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900"
                                        >
                                            Unduh
                                        </a>
                                    @else
                                        <span class="rounded-md border border-neutral-200 bg-neutral-50 px-2 py-1 text-[11px] font-medium text-neutral-400">
                                            Lihat saja
                                        </span>
                                    @endif
                                </div>

                                <button
                                    type="button"
                                    @click="menuOpen = !menuOpen"
                                    @click.outside="menuOpen = false"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 transition hover:bg-neutral-50 hover:text-neutral-900"
                                    aria-label="Menu aksi arsip favorit"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="1" />
                                        <circle cx="19" cy="12" r="1" />
                                        <circle cx="5" cy="12" r="1" />
                                    </svg>
                                </button>

                                <div
                                    x-show="menuOpen"
                                    x-transition
                                    style="display: none;"
                                    @class([
                                        'absolute right-0 z-30 w-44 rounded-xl border border-neutral-200 bg-white p-1.5 text-left shadow-lg',
                                        'top-full mt-1.5' => $loop->first && $archives->count() === 1,
                                        'bottom-full mb-1.5' => ! ($loop->first && $archives->count() === 1),
                                    ])
                                >
                                    <button
                                        type="button"
                                        @click="menuOpen = false; $dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                        class="flex w-full items-center rounded-lg px-3 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                    >
                                        Lihat Detail
                                    </button>
                                    <button
                                        type="button"
                                        @click="copyLink(@js(route('student.archives.show', $archive)))"
                                        class="flex w-full items-center rounded-lg px-3 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                    >
                                        Salin Link
                                    </button>
                                    @can('report', $archive)
                                        <button
                                            type="button"
                                            @click="menuOpen = false; $dispatch('open-report-modal', { url: @js(route('student.archives.report', $archive)), title: @js($archive->title) })"
                                            class="flex w-full items-center rounded-lg px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"
                                        >
                                            Laporkan Arsip
                                        </button>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($archives->hasPages())
                    <div class="border-t border-neutral-200 px-4 py-3 sm:px-6">
                        {{ $archives->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>

    <x-archive-slide-over />
    <x-report-archive-modal />
@endsection
