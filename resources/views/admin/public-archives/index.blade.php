@extends('layouts.admin')

@section('title', 'Arsip Publik Mahasiswa — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Arsip Publik')

@section('content')
    @php
        $hasActiveFilters = $filters['q'] !== ''
            || $filters['category_id'] !== null
            || $filters['subject_id'] !== null
            || $filters['semester_id'] !== null
            || ($filters['study_program'] ?? '') !== ''
            || $filters['sort'] !== 'latest';
    @endphp

    <div
        x-data="{
            viewMode: localStorage.getItem('arsipkuliah_admin_public_view') === 'grid' ? 'grid' : 'list',
            setViewMode(mode) {
                this.viewMode = mode;
                localStorage.setItem('arsipkuliah_admin_public_view', mode);
            },
            async copyLink(url) {
                const ok = await window.arsipCopyText(url);
                this.$dispatch('notify', ok
                    ? { message: 'Link arsip berhasil disalin' }
                    : { message: 'Gagal menyalin link arsip.', type: 'error' }
                );
            }
        }"
        class="space-y-4 sm:space-y-6"
    >
        {{-- Quick Category Tabs & Desktop List/Grid Switcher --}}
        <x-archive-category-tabs
            route-name="admin.public-archives.index"
            :categories="$categories"
            :filters="$filters"
            :all-label="'Semua (' . $totalPublicArchives . ')'"
        >
            <div class="inline-flex items-center rounded-lg border border-neutral-200 bg-white p-1">
                <button
                    type="button"
                    @click="setViewMode('list')"
                    :class="viewMode === 'list' ? 'bg-neutral-900 text-white shadow-xs' : 'text-neutral-600 hover:text-neutral-900'"
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition"
                    aria-label="Tampilan daftar"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                    :class="viewMode === 'grid' ? 'bg-neutral-900 text-white shadow-xs' : 'text-neutral-600 hover:text-neutral-900'"
                    class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition"
                    aria-label="Tampilan grid"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
            :action="route('admin.public-archives.index')"
            :filters="$filters"
            :subjects="$subjects"
            :semesters="$semesters"
            :study-programs="$studyPrograms"
            search-id="admin_public_q"
            subject-id="admin_public_subject_id"
            semester-id="admin_public_semester_id"
            study-program-id="admin_public_study_program"
            sort-id="admin_public_sort"
            search-placeholder="Cari judul, mata kuliah, nama, atau NIM..."
            search-aria-label="Cari judul, mata kuliah, nama, atau NIM"
        />

        <div data-live-search-results class="space-y-4">
            @if ($hasActiveFilters)
                <div class="flex items-center justify-between text-xs text-neutral-500">
                    <span>Menampilkan {{ $archives->total() }} arsip publik sesuai filter aktif.</span>
                    <a href="{{ route('admin.public-archives.index') }}" data-live-filter-reset class="font-medium text-neutral-700 underline underline-offset-4 hover:text-neutral-900">
                        Reset semua filter
                    </a>
                </div>
            @endif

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
                            @if ($totalPublicArchives > 0)
                                Tidak ada arsip publik yang cocok
                            @else
                                Belum ada arsip publik mahasiswa
                            @endif
                        </h2>
                        <p class="mt-1 text-xs text-neutral-500">
                            @if ($totalPublicArchives > 0)
                                Coba ubah kata kunci pencarian atau reset filter yang sedang aktif.
                            @else
                                Arsip yang diatur ke status Publik oleh mahasiswa aktif akan tampil di halaman ini.
                            @endif
                        </p>
                        @if ($totalPublicArchives > 0)
                            <div class="mt-4">
                                <a
                                    href="{{ route('admin.public-archives.index') }}"
                                    data-live-filter-reset
                                    class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                                >
                                    Tampilkan Semua Arsip Publik
                                </a>
                            </div>
                        @endif
                    </div>
                @else
                    {{-- Desktop List Table --}}
                    <div x-show="viewMode === 'list'" class="hidden md:block">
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
                                        $ownerProfile = $archive->user?->studentProfile;
                                        $canDownload = auth()->user()->can('download', $archive);
                                    @endphp
                                    <tr class="transition hover:bg-neutral-50/70">
                                        <td class="max-w-xs px-6 py-3.5">
                                            <button
                                                type="button"
                                                @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                                class="flex w-full items-center gap-3 text-left"
                                            >
                                                <x-file-icon :extension="$archive->extension" size="h-7 w-7" />
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <p class="truncate font-medium text-neutral-900 hover:underline">
                                                            {{ $archive->title }}
                                                        </p>
                                                        @if ($archive->moderation_status === \App\Enums\ModerationStatus::UnderReview)
                                                            <span class="shrink-0 rounded-full border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">
                                                                Ditinjau
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="truncate text-xs text-neutral-500">
                                                        {{ $archive->category?->name ?? '-' }} · {{ strtoupper($archive->extension) }}
                                                    </p>
                                                </div>
                                            </button>
                                        </td>

                                        <td class="px-4 py-3.5">
                                            @if ($archive->user)
                                                <a
                                                    href="{{ route('admin.students.show', $archive->user) }}"
                                                    class="text-sm font-medium text-neutral-800 hover:text-neutral-900 hover:underline"
                                                >
                                                    {{ $archive->user->name }}
                                                </a>
                                            @else
                                                <p class="text-sm text-neutral-800">-</p>
                                            @endif
                                            @if ($ownerProfile)
                                                <p class="text-xs text-neutral-500">
                                                    {{ $ownerProfile->nim }} · {{ $ownerProfile->study_program }}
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
                                            <div class="inline-flex items-center justify-end gap-1.5">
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

                                                <button
                                                    type="button"
                                                    @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                                    class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900"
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

                    {{-- Desktop Grid Cards View --}}
                    <div
                        x-show="viewMode === 'grid'"
                        style="display: none;"
                        class="hidden gap-4 p-5 md:grid md:grid-cols-2 lg:grid-cols-3"
                    >
                        @foreach ($archives as $archive)
                            @php
                                $ownerProfile = $archive->user?->studentProfile;
                                $canDownload = auth()->user()->can('download', $archive);
                            @endphp
                            <div class="flex flex-col justify-between rounded-xl border border-neutral-200 bg-white p-4 transition hover:border-neutral-300 hover:shadow-xs">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <button
                                            type="button"
                                            @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                            class="flex min-w-0 items-start gap-3 text-left"
                                        >
                                            <x-file-icon :extension="$archive->extension" size="h-8 w-8 mt-0.5" />
                                            <div class="min-w-0">
                                                <p class="line-clamp-2 text-sm font-medium text-neutral-900 hover:underline">
                                                    {{ $archive->title }}
                                                </p>
                                                <p class="mt-0.5 truncate text-[11px] text-neutral-500">
                                                    {{ $archive->category?->name ?? '-' }} · {{ strtoupper($archive->extension) }}
                                                </p>
                                            </div>
                                        </button>

                                        @if ($archive->moderation_status === \App\Enums\ModerationStatus::UnderReview)
                                            <span class="shrink-0 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-700">
                                                Ditinjau
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-3 space-y-1 border-t border-neutral-100 pt-3 text-xs">
                                        <p class="truncate text-neutral-700">
                                            @if ($archive->user)
                                                <a href="{{ route('admin.students.show', $archive->user) }}" class="font-medium hover:underline">
                                                    {{ $archive->user->name }}
                                                </a>
                                            @else
                                                -
                                            @endif
                                            @if ($ownerProfile)
                                                <span class="text-neutral-400">· {{ $ownerProfile->nim }}</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-neutral-500">
                                            {{ $archive->subject?->name ?? $archive->custom_subject_name }} · {{ $archive->semester?->name }}
                                        </p>
                                        <p class="text-[11px] text-neutral-400">
                                            {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }} · {{ $archive->created_at?->format('d M Y') }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-3.5 flex items-center justify-between gap-2 border-t border-neutral-100 pt-3 text-xs">
                                    <div class="flex items-center gap-2">
                                        @if ($canDownload)
                                            <a
                                                href="{{ route('student.archives.download', $archive) }}"
                                                class="font-medium text-neutral-700 hover:text-neutral-900"
                                            >
                                                Unduh
                                            </a>
                                        @else
                                            <span class="text-neutral-400">Lihat saja</span>
                                        @endif
                                        <span class="text-neutral-300">·</span>
                                        <button
                                            type="button"
                                            @click="copyLink(@js(route('student.archives.show', $archive)))"
                                            class="font-medium text-neutral-600 hover:text-neutral-900"
                                        >
                                            Salin Link
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        @click="$dispatch('open-archive-detail', { url: @js(route('student.archives.show', $archive)) })"
                                        class="font-medium text-neutral-900 underline underline-offset-4"
                                    >
                                        Detail
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Mobile Vertical Cards --}}
                    <div class="divide-y divide-neutral-200 md:hidden">
                        @foreach ($archives as $archive)
                            @php
                                $ownerProfile = $archive->user?->studentProfile;
                                $canDownload = auth()->user()->can('download', $archive);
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
                                            @if ($archive->moderation_status === \App\Enums\ModerationStatus::UnderReview)
                                                <span class="shrink-0 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-medium text-amber-700">
                                                    Ditinjau
                                                </span>
                                            @else
                                                <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700">
                                                    {{ $archive->category?->name ?? 'Publik' }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 truncate text-xs text-neutral-600">
                                            {{ $archive->user?->name ?? '-' }}
                                            @if ($ownerProfile)
                                                · {{ $ownerProfile->nim }}
                                            @endif
                                        </p>
                                        <p class="mt-0.5 truncate text-[11px] text-neutral-400">
                                            {{ strtoupper($archive->extension) }} · {{ $archive->subject?->name ?? $archive->custom_subject_name }} · {{ $archive->semester?->name }} · {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-2 border-t border-neutral-100 pt-2.5 text-xs">
                                    <div class="flex items-center gap-1.5">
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
                                        @click="copyLink(@js(route('student.archives.show', $archive)))"
                                        class="rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-600 transition hover:bg-neutral-50 hover:text-neutral-900"
                                    >
                                        Salin Link
                                    </button>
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
@endsection
