@extends('layouts.student')

@section('title', 'Arsip Publik Kampus — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Dashboard / Arsip Publik')

@section('content')
    @php
        $hasActiveFilters = $filters['q'] !== ''
            || $filters['category_id'] !== null
            || $filters['subject_id'] !== null
            || $filters['semester_id'] !== null
            || ($filters['study_program'] ?? '') !== ''
            || $filters['sort'] !== 'latest';
    @endphp

    <div x-data class="space-y-4 sm:space-y-6">
        {{-- Quick Category Tabs (Auto-scrolls active tab + swipe/arrows on mobile) --}}
        <x-archive-category-tabs
            route-name="student.public-archives.index"
            :categories="$categories"
            :filters="$filters"
        />

        {{-- Compact Collapsible Filter Toolbar --}}
        <x-archive-filter-bar
            :action="route('student.public-archives.index')"
            :filters="$filters"
            :subjects="$subjects"
            :semesters="$semesters"
            :study-programs="$studyPrograms"
            search-id="public_q"
            subject-id="public_subject_id"
            semester-id="public_semester_id"
            study-program-id="public_study_program"
            sort-id="public_sort"
            search-placeholder="Cari judul, mata kuliah, atau pemilik..."
            search-aria-label="Cari judul, mata kuliah, atau pemilik"
        />

        <div data-live-search-results class="space-y-4">
        @if ($hasActiveFilters)
            <div class="flex items-center justify-between text-xs text-neutral-500">
                <span>Menampilkan {{ $archives->total() }} arsip publik sesuai filter aktif.</span>
                <a href="{{ route('student.public-archives.index') }}" data-live-filter-reset class="font-medium text-neutral-700 underline underline-offset-4 hover:text-neutral-900">
                    Reset semua filter
                </a>
            </div>
        @endif

        {{-- Listing --}}
        <section class="rounded-xl border border-neutral-200 bg-white">
            @if ($archives->isEmpty())
                <div class="p-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-100 text-neutral-500">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                            <path d="M2 12h20" />
                        </svg>
                    </div>
                    <h2 class="mt-3 text-sm font-semibold text-neutral-900">
                        @if ($hasAnyPublicArchives)
                            Tidak ada arsip publik yang cocok
                        @else
                            Belum ada arsip publik di kampus
                        @endif
                    </h2>
                    <p class="mt-1 text-xs text-neutral-500">
                        @if ($hasAnyPublicArchives)
                            Coba ubah kata kunci pencarian atau pilih filter lain.
                        @else
                            Arsip yang dibagikan secara publik oleh mahasiswa STMIK IN Pekanbaru akan tampil di sini.
                        @endif
                    </p>
                    @if ($hasAnyPublicArchives)
                        <div class="mt-4">
                            <a
                                href="{{ route('student.public-archives.index') }}"
                                data-live-filter-reset
                                class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                            >
                                Tampilkan Semua Arsip Publik
                            </a>
                        </div>
                    @endif
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Judul Arsip</th>
                                <th class="px-4 py-3">Pemilik</th>
                                <th class="px-4 py-3">Mata Kuliah &amp; Semester</th>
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
                                            {{ $archive->user?->name ?? '-' }}
                                            @if ($isOwner)
                                                <span class="ml-1 rounded-full bg-neutral-100 px-1.5 py-0.5 text-[10px] font-medium text-neutral-600">Anda</span>
                                            @endif
                                        </p>
                                        @if ($ownerProfile)
                                            <p class="text-xs text-neutral-500">
                                                {{ $ownerProfile->study_program }} · {{ $ownerProfile->cohort_year }}
                                            </p>
                                        @endif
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
                                        <p class="text-sm text-neutral-700">{{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}</p>
                                        <p class="text-xs text-neutral-500">{{ $archive->created_at?->format('d M Y') }}</p>
                                    </td>

                                    <td class="px-6 py-3.5 text-right">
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
                                            class="relative inline-flex items-center justify-end gap-1.5"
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

                                            <x-favorite-button
                                                :url="route('student.archives.favorite.toggle', $archive)"
                                                :favorited="(bool) $archive->is_favorited"
                                            />

                                            <button
                                                type="button"
                                                @click="menuOpen = !menuOpen"
                                                @click.outside="menuOpen = false"
                                                class="inline-flex items-center justify-center rounded-lg border border-neutral-200 bg-white p-1.5 text-neutral-600 transition hover:bg-neutral-50 hover:text-neutral-900"
                                                aria-label="Menu aksi arsip publik"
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
                            $ownerProfile = $archive->user?->studentProfile;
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
                                            <span class="shrink-0 rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-medium text-neutral-600">Anda</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-neutral-600">
                                        {{ $archive->user?->name ?? '-' }}
                                        @if ($ownerProfile)
                                            · {{ $ownerProfile->study_program }} {{ $ownerProfile->cohort_year }}
                                        @endif
                                    </p>
                                    <p class="mt-0.5 truncate text-[11px] text-neutral-400">
                                        {{ $archive->subject?->name ?? $archive->custom_subject_name }} · {{ $archive->semester?->name }} · {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}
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
                                    aria-label="Menu aksi arsip publik"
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
    </div>

    <x-archive-slide-over />
    <x-report-archive-modal />
@endsection
