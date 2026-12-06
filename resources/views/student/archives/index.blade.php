@extends('layouts.student')

@section('title', 'Arsip Saya — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Dashboard / Arsip Saya')

@section('banner_actions')
    <button
        type="button"
        @click="$dispatch('open-upload-modal')"
        class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-medium text-white shadow-xs transition hover:bg-neutral-800 sm:px-4 sm:py-2.5 sm:text-sm"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 12h14" />
            <path d="M12 5v14" />
        </svg>
        <span>Upload File</span>
    </button>
@endsection

@section('content')
    @php
        $hasActiveFilters = $filters['q'] !== ''
            || $filters['category_id'] !== null
            || $filters['subject_id'] !== null
            || $filters['semester_id'] !== null
            || $filters['sort'] !== 'latest';
    @endphp

    <div
        x-data="{
            viewMode: localStorage.getItem('arsipkuliah_archives_view') === 'grid' ? 'grid' : 'list',
            setViewMode(mode) {
                this.viewMode = mode;
                localStorage.setItem('arsipkuliah_archives_view', mode);
            },
        }"
        class="space-y-4 sm:space-y-6"
    >

        {{-- Quick Category Tabs + Desktop Grid/List Switcher --}}
        <x-archive-category-tabs
            route-name="student.archives.index"
            :categories="$categories"
            :filters="$filters"
        >
            <div class="inline-flex items-center rounded-lg border border-neutral-200 bg-white p-0.5" role="group" aria-label="Mode tampilan arsip">
                <button
                    type="button"
                    @click="setViewMode('list')"
                    :class="viewMode === 'list' ? 'bg-neutral-900 text-white' : 'text-neutral-500 hover:text-neutral-900'"
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition"
                    title="Tampilan Tabel"
                    aria-label="Tampilan Tabel"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="8" x2="21" y1="6" y2="6" />
                        <line x1="8" x2="21" y1="12" y2="12" />
                        <line x1="8" x2="21" y1="18" y2="18" />
                        <line x1="3" x2="3.01" y1="6" y2="6" />
                        <line x1="3" x2="3.01" y1="12" y2="12" />
                        <line x1="3" x2="3.01" y1="18" y2="18" />
                    </svg>
                    <span>List</span>
                </button>
                <button
                    type="button"
                    @click="setViewMode('grid')"
                    :class="viewMode === 'grid' ? 'bg-neutral-900 text-white' : 'text-neutral-500 hover:text-neutral-900'"
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition"
                    title="Tampilan Grid"
                    aria-label="Tampilan Grid"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect width="7" height="7" x="3" y="3" rx="1" />
                        <rect width="7" height="7" x="14" y="3" rx="1" />
                        <rect width="7" height="7" x="14" y="14" rx="1" />
                        <rect width="7" height="7" x="3" y="14" rx="1" />
                    </svg>
                    <span>Grid</span>
                </button>
            </div>
        </x-archive-category-tabs>

        {{-- Compact Collapsible Filter Toolbar --}}
        <x-archive-filter-bar
            :action="route('student.archives.index')"
            :filters="$filters"
            :subjects="$subjects"
            :semesters="$semesters"
            search-id="filter_q"
            subject-id="filter_subject_id"
            semester-id="filter_semester_id"
            sort-id="filter_sort"
            search-placeholder="Cari judul atau mata kuliah..."
            search-aria-label="Cari judul atau mata kuliah"
        />

        <div data-live-search-results class="space-y-4">
        @if ($hasActiveFilters)
            <div class="flex items-center justify-between text-xs text-neutral-500">
                <span>Menampilkan {{ $archives->total() }} arsip sesuai filter aktif.</span>
                <a href="{{ route('student.archives.index') }}" data-live-filter-reset class="font-medium text-neutral-700 underline underline-offset-4 hover:text-neutral-900">
                    Reset semua filter
                </a>
            </div>
        @endif

        {{-- Archive List --}}
        <section class="rounded-xl border border-neutral-200 bg-white">
            @if ($archives->isEmpty())
                <div class="p-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-100 text-neutral-500">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                        </svg>
                    </div>
                    <h2 class="mt-3 text-sm font-semibold text-neutral-900">
                        @if ($hasAnyArchives)
                            Tidak ada arsip ditemukan
                        @else
                            Belum ada arsip di ruang Anda
                        @endif
                    </h2>
                    <p class="mt-1 text-xs text-neutral-500">
                        @if ($hasAnyArchives)
                            Coba ubah kata kunci pencarian atau hapus sebagian filter.
                        @else
                            Unggah file tugas, makalah, atau arsip proyek pertama Anda untuk mulai mengorganisir kuliah.
                        @endif
                    </p>
                    <div class="mt-4">
                        @if ($hasAnyArchives)
                            <a
                                href="{{ route('student.archives.index') }}"
                                data-live-filter-reset
                                class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                            >
                                Tampilkan Semua Arsip
                            </a>
                        @else
                            <button
                                type="button"
                                @click="$dispatch('open-upload-modal')"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800"
                            >
                                + Upload File
                            </button>
                        @endif
                    </div>
                </div>
            @else
                {{-- Desktop 5-Column Table (List View) --}}
                <div x-show="viewMode === 'list'" class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Judul Arsip</th>
                                <th class="px-4 py-3">Mata Kuliah &amp; Semester</th>
                                <th class="px-4 py-3">Visibilitas</th>
                                <th class="px-4 py-3">Ukuran &amp; Tanggal</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($archives as $archive)
                                <tr class="transition hover:bg-neutral-50/70">
                                    {{-- Col 1: Judul Arsip --}}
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
                                                    {{ $archive->original_filename }} · {{ strtoupper($archive->extension) }}
                                                </p>
                                            </div>
                                        </button>
                                    </td>

                                    {{-- Col 2: Mata Kuliah & Semester --}}
                                    <td class="px-4 py-3.5">
                                        <p class="text-sm text-neutral-800">
                                            {{ $archive->subject?->name ?? $archive->custom_subject_name }}
                                        </p>
                                        <p class="text-xs text-neutral-500">
                                            {{ $archive->semester?->name }} · {{ $archive->academic_year }}
                                        </p>
                                    </td>

                                    {{-- Col 3: Visibilitas --}}
                                    <td class="px-4 py-3.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($archive->visibility === \App\Enums\ArchiveVisibility::Public)
                                                <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                                    Publik
                                                </span>
                                            @else
                                                <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-600">
                                                    Privat
                                                </span>
                                            @endif

                                            @if ($archive->moderation_status === \App\Enums\ModerationStatus::UnderReview)
                                                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">
                                                    Ditinjau Admin
                                                </span>
                                            @elseif ($archive->moderation_status === \App\Enums\ModerationStatus::Unpublished)
                                                <span class="inline-flex rounded-full border border-red-200 bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-700">
                                                    Unpublished
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Col 4: Ukuran & Tanggal --}}
                                    <td class="px-4 py-3.5">
                                        <p class="text-sm text-neutral-700">{{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}</p>
                                        <p class="text-xs text-neutral-500">{{ $archive->created_at?->format('d M Y') }}</p>
                                    </td>

                                    {{-- Col 5: Aksi --}}
                                    <td class="px-6 py-3.5 text-right">
                                        <div
                                            x-data="{
                                                menuOpen: false,
                                                copied: false,
                                                async copyLink(url) {
                                                    const ok = await window.arsipCopyText(url);
                                                    if (ok) {
                                                        this.copied = true;
                                                        this.$dispatch('notify', { message: 'Link arsip berhasil disalin' });
                                                        setTimeout(() => { this.copied = false; this.menuOpen = false; }, 1200);
                                                    } else {
                                                        this.$dispatch('notify', { message: 'Gagal menyalin link arsip.', type: 'error' });
                                                    }
                                                }
                                            }"
                                            class="relative inline-flex items-center justify-end gap-1.5"
                                        >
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

                                            <x-favorite-button
                                                :url="route('student.archives.favorite.toggle', $archive)"
                                                :favorited="(bool) $archive->is_favorited"
                                            />

                                            <button
                                                type="button"
                                                @click="menuOpen = !menuOpen"
                                                @click.outside="menuOpen = false"
                                                class="inline-flex items-center justify-center rounded-lg border border-neutral-200 bg-white p-1.5 text-neutral-600 transition hover:bg-neutral-50 hover:text-neutral-900"
                                                aria-label="Menu aksi arsip"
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
                                                class="absolute top-full right-0 z-30 mt-1.5 w-44 rounded-xl border border-neutral-200 bg-white p-1.5 text-left shadow-sm"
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
                                                    <span x-text="copied ? 'Link Tersalin!' : 'Salin Link'">Salin Link</span>
                                                </button>
                                                @can('update', $archive)
                                                    <a
                                                        href="{{ route('student.archives.edit', $archive) }}"
                                                        class="flex w-full items-center rounded-lg px-3 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                                    >
                                                        Edit / Ganti File
                                                    </a>
                                                @endcan
                                                @can('delete', $archive)
                                                    <button
                                                        type="button"
                                                        @click="menuOpen = false; $dispatch('open-confirm-modal', {
                                                            title: 'Pindahkan Arsip ke Sampah?',
                                                            message: 'Arsip ini akan dipindahkan ke Sampah dan masih bisa dipulihkan dalam 30 hari sebelum terhapus permanen.',
                                                            itemLabel: @js($archive->title),
                                                            confirmText: 'Pindahkan ke Sampah',
                                                            action: @js(route('student.archives.destroy', $archive)),
                                                            method: 'DELETE'
                                                        })"
                                                        class="flex w-full items-center rounded-lg px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"
                                                    >
                                                        Hapus ke Sampah
                                                    </button>
                                                @endcan
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Desktop Card Grid (Grid View) --}}
                <div x-show="viewMode === 'grid'" style="display: none;" class="hidden grid-cols-2 gap-4 p-5 md:grid lg:grid-cols-3">
                    @foreach ($archives as $archive)
                        <div class="group flex flex-col justify-between rounded-xl border border-neutral-200 bg-white p-4 transition duration-200 hover:-translate-y-0.5 hover:border-neutral-300 hover:shadow-sm">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <button
                                        type="button"
                                        @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-neutral-100 bg-neutral-50 transition group-hover:bg-neutral-100/80"
                                        aria-label="Lihat detail {{ $archive->title }}"
                                    >
                                        <x-file-icon :extension="$archive->extension" size="h-6 w-6" />
                                    </button>

                                    <div class="flex items-center gap-1.5">
                                        @if ($archive->visibility === \App\Enums\ArchiveVisibility::Public)
                                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                                Publik
                                            </span>
                                        @else
                                            <span class="rounded-full border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-[11px] font-medium text-neutral-600">
                                                Privat
                                            </span>
                                        @endif

                                        <x-favorite-button
                                            :url="route('student.archives.favorite.toggle', $archive)"
                                            :favorited="(bool) $archive->is_favorited"
                                        />
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                    class="mt-3.5 block w-full truncate text-left text-sm font-semibold text-neutral-900 hover:underline"
                                    title="{{ $archive->title }}"
                                >
                                    {{ $archive->title }}
                                </button>

                                <p class="mt-1 truncate text-xs text-neutral-500">
                                    {{ $archive->subject?->name ?? $archive->custom_subject_name ?? '-' }}
                                </p>
                                <p class="mt-0.5 truncate text-[11px] text-neutral-400">
                                    {{ $archive->category?->name }} · {{ $archive->semester?->name }} ({{ $archive->academic_year }})
                                </p>
                            </div>

                            <div class="mt-4 flex items-center justify-between gap-2 border-t border-neutral-100 pt-3 text-xs">
                                <span class="text-neutral-500">
                                    {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }} · {{ $archive->created_at?->format('d M Y') }}
                                </span>

                                <div class="flex items-center gap-2.5">
                                    <a
                                        href="{{ route('student.archives.download', $archive) }}"
                                        class="font-medium text-neutral-700 hover:text-neutral-900"
                                    >
                                        Unduh
                                    </a>
                                    @can('update', $archive)
                                        <a
                                            href="{{ route('student.archives.edit', $archive) }}"
                                            class="font-medium text-neutral-700 hover:text-neutral-900"
                                        >
                                            Edit
                                        </a>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Mobile Vertical Stacked List (AC-23 Zero Horizontal Overflow) --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($archives as $archive)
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
                                        @if ($archive->visibility === \App\Enums\ArchiveVisibility::Public)
                                            <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700">
                                                Publik
                                            </span>
                                        @else
                                            <span class="shrink-0 rounded-full border border-neutral-200 bg-neutral-100 px-2 py-0.5 text-[10px] font-medium text-neutral-600">
                                                Privat
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-neutral-600">
                                        {{ $archive->subject?->name ?? $archive->custom_subject_name }} · {{ $archive->semester?->name }}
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
                                        :favorited="(bool) $archive->is_favorited"
                                    />

                                    <button
                                        type="button"
                                        @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900"
                                    >
                                        Detail
                                    </button>

                                    <a
                                        href="{{ route('student.archives.download', $archive) }}"
                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900"
                                    >
                                        Unduh
                                    </a>
                                </div>

                                <button
                                    type="button"
                                    @click="menuOpen = !menuOpen"
                                    @click.outside="menuOpen = false"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 transition hover:bg-neutral-50 hover:text-neutral-900"
                                    aria-label="Menu aksi arsip"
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
                                    class="absolute right-0 bottom-full z-30 mb-1.5 w-44 rounded-xl border border-neutral-200 bg-white p-1.5 text-left shadow-lg"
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
                                    @can('update', $archive)
                                        <a
                                            href="{{ route('student.archives.edit', $archive) }}"
                                            class="flex w-full items-center rounded-lg px-3 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-100"
                                        >
                                            Edit / Ganti File
                                        </a>
                                    @endcan
                                    @can('delete', $archive)
                                        <button
                                            type="button"
                                            @click="menuOpen = false; $dispatch('open-confirm-modal', {
                                                title: 'Pindahkan Arsip ke Sampah?',
                                                message: 'Arsip ini akan dipindahkan ke Sampah dan masih bisa dipulihkan dalam 30 hari sebelum terhapus permanen.',
                                                itemLabel: @js($archive->title),
                                                confirmText: 'Pindahkan ke Sampah',
                                                action: @js(route('student.archives.destroy', $archive)),
                                                method: 'DELETE'
                                            })"
                                            class="flex w-full items-center rounded-lg px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"
                                        >
                                            Hapus ke Sampah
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
    </div>

    <x-upload-archive-modal :categories="$categories" :subjects="$subjects" :semesters="$semesters" />
    <x-archive-slide-over />
@endsection
