@extends('layouts.student')

@section('title', 'Dashboard — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Dashboard')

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
    <div x-data class="space-y-6 sm:space-y-8">
        {{-- Section 1: Category Folder Cards (Modern Soft-Folder Aesthetic) --}}
        <section>
            <h2 class="text-sm font-semibold text-neutral-800">Kategori Arsip</h2>

            <div class="mt-3 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <a
                        href="{{ route('student.archives.index', ['category_id' => $category->id]) }}"
                        class="group flex flex-col justify-between rounded-xl border border-neutral-200 bg-white p-4 transition duration-200 hover:-translate-y-0.5 hover:border-neutral-300 hover:shadow-sm"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <x-category-folder-icon :slug="$category->slug" :icon="$category->icon" />

                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-neutral-300 transition-all duration-200 group-hover:translate-x-0.5 group-hover:text-neutral-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 17 17 7" />
                                <path d="M7 7h10v10" />
                            </svg>
                        </div>

                        <div class="mt-4">
                            <p class="truncate text-sm font-semibold text-neutral-900">
                                {{ $category->name }}
                            </p>
                            <p class="mt-0.5 text-xs text-neutral-500">
                                {{ $category->archives_count }} file · {{ \App\Support\ByteFormatter::format((int) ($category->archives_sum_file_size_bytes ?? 0)) }}
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Section 2: Recent Files (Strictly 1 row, max 4 cards) --}}
        @if ($recentArchives->isNotEmpty())
            <section>
                <h2 class="text-sm font-semibold text-neutral-800">Arsip Terbaru</h2>

                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($recentArchives as $archive)
                        <button
                            type="button"
                            @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                            class="group flex items-center gap-3 rounded-xl border border-neutral-200 bg-white p-3.5 text-left transition duration-200 hover:-translate-y-0.5 hover:border-neutral-300 hover:shadow-sm"
                        >
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-neutral-100 bg-neutral-50 transition group-hover:bg-neutral-100/80">
                                <x-file-icon :extension="$archive->extension" size="h-5 w-5" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-neutral-900">
                                    {{ $archive->title }}
                                </p>
                                <p class="mt-0.5 truncate text-xs text-neutral-500">
                                    {{ $archive->created_at?->format('d M Y') }} · {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}
                                </p>
                            </div>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Section 3: Compact Recent Archive Table with Quick Category Tabs & 1 Search Box --}}
        <section class="rounded-xl border border-neutral-200 bg-white">
            <div class="space-y-3 border-b border-neutral-200 px-4 py-4 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-neutral-800">Daftar Arsip</h2>
                    <a
                        href="{{ route('student.archives.index') }}"
                        class="text-xs font-medium text-neutral-600 underline underline-offset-4 hover:text-neutral-900"
                    >
                        Lihat semua
                    </a>
                </div>

                <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    {{-- Smart Category Tabs (Auto-scrolls active tab + swipe/arrows on mobile) --}}
                    <x-archive-category-tabs
                        route-name="student.dashboard"
                        :categories="$categories"
                        :filters="['category_id' => $selectedCategoryId, 'q' => $search]"
                    />

                    {{-- Single Lightweight Search Box --}}
                    <form method="GET" action="{{ route('student.dashboard') }}" data-live-search-form class="flex w-full items-center gap-2 md:w-auto md:shrink-0">
                        @if ($selectedCategoryId !== null)
                            <input type="hidden" name="category_id" value="{{ $selectedCategoryId }}">
                        @endif
                        <div class="relative min-w-0 flex-1 md:w-56">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400" aria-hidden="true">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8" />
                                    <path d="m21 21-4.3-4.3" />
                                </svg>
                            </span>
                            <input
                                type="search"
                                name="q"
                                value="{{ $search }}"
                                autocomplete="off"
                                placeholder="Cari judul atau mata kuliah..."
                                class="w-full rounded-lg border border-neutral-200 bg-white py-2 pr-3 pl-9 text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none sm:py-1.5"
                            >
                        </div>
                        <button
                            type="submit"
                            class="hidden rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 hover:bg-neutral-50 md:inline-flex"
                        >
                            Cari
                        </button>
                    </form>
                </div>
            </div>

            <div data-live-search-results>
            @if ($tableArchives->isEmpty())
                <div class="p-10 text-center">
                    <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-xl bg-neutral-100 text-neutral-500">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
                            <path d="M14 2v4a2 2 0 0 0 2 2h4" />
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-neutral-900">
                        @if ($search !== '' || $selectedCategoryId !== null)
                            Tidak ada arsip yang cocok
                        @else
                            Belum ada arsip tersimpan
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-neutral-500">
                        @if ($search !== '' || $selectedCategoryId !== null)
                            Coba ubah kata kunci pencarian atau pilih kategori lain.
                        @else
                            Mulai simpan tugas, makalah, atau proyek kuliah pertama Anda.
                        @endif
                    </p>
                    <div class="mt-4">
                        @if ($search !== '' || $selectedCategoryId !== null)
                            <a
                                href="{{ route('student.dashboard') }}"
                                data-live-filter-reset
                                class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                            >
                                Reset Filter
                            </a>
                        @else
                            <button
                                type="button"
                                @click="$dispatch('open-upload-modal')"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800"
                            >
                                + Upload Arsip Pertama
                            </button>
                        @endif
                    </div>
                </div>
            @else
                {{-- Desktop 5-Column Table --}}
                <div class="hidden md:block">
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
                            @foreach ($tableArchives as $archive)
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
                                                    {{ $archive->original_filename }}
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
                                        @if ($archive->visibility === \App\Enums\ArchiveVisibility::Public)
                                            <span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700">
                                                Publik
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full border border-neutral-200 bg-neutral-100 px-2.5 py-0.5 text-xs font-medium text-neutral-600">
                                                Privat
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="text-sm text-neutral-700">{{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}</p>
                                        <p class="text-xs text-neutral-500">{{ $archive->created_at?->format('d M Y') }}</p>
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <x-favorite-button
                                                :url="route('student.archives.favorite.toggle', $archive)"
                                                :favorited="(bool) $archive->is_favorited"
                                            />
                                            <a
                                                href="{{ route('student.archives.download', $archive) }}"
                                                class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                            >
                                                Unduh
                                            </a>
                                            <button
                                                type="button"
                                                @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                                class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                            >
                                                Detail
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Stacked Cards --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($tableArchives as $archive)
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
                                    @class([
                                        'absolute right-0 z-30 w-44 rounded-xl border border-neutral-200 bg-white p-1.5 text-left shadow-lg',
                                        'top-full mt-1.5' => $loop->first && $tableArchives->count() === 1,
                                        'bottom-full mb-1.5' => ! ($loop->first && $tableArchives->count() === 1),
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
            @endif
            </div>
        </section>
    </div>

    <x-archive-slide-over />
@endsection
