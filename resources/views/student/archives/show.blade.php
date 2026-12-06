@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.student')

@section('title', $archive->title . ' — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', auth()->user()->isAdmin() ? 'Admin / Detail Arsip' : ($isOwner ? 'Arsip Saya / Detail Arsip' : 'Arsip Publik / Detail Arsip'))

@section('content')
    <div
        x-data="{
            copied: false,
            async copyLink(url) {
                const ok = await window.arsipCopyText(url);
                if (ok) {
                    this.copied = true;
                    this.$dispatch('notify', { message: 'Link arsip berhasil disalin' });
                    setTimeout(() => this.copied = false, 2000);
                } else {
                    this.$dispatch('notify', { message: 'Gagal menyalin link arsip.', type: 'error' });
                }
            }
        }"
        class="mx-auto max-w-4xl space-y-6"
    >
        <div>
            <a
                href="{{ auth()->user()->isAdmin() ? route('admin.public-archives.index') : ($isOwner ? route('student.archives.index') : route('student.public-archives.index')) }}"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-neutral-900"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                <span>Kembali</span>
            </a>
        </div>

        <section class="rounded-xl border border-neutral-200 bg-white p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-neutral-200 pb-6">
                <div class="flex items-start gap-3.5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-neutral-50">
                        <x-file-icon :extension="$archive->extension" size="h-6 w-6" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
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
                                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                    Ditinjau Admin
                                </span>
                            @elseif ($archive->moderation_status === \App\Enums\ModerationStatus::Unpublished)
                                <span class="inline-flex rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700">
                                    Unpublished
                                </span>
                            @endif
                        </div>

                        <h1 class="mt-2 text-xl font-semibold text-neutral-900">
                            {{ $archive->title }}
                        </h1>
                        <p class="mt-1 text-xs text-neutral-500">
                            {{ $archive->original_filename }} · {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}
                        </p>
                    </div>
                </div>

                <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
                    @if ($canPreview)
                        <button
                            type="button"
                            @click="$dispatch('open-archive-preview', {
                                title: @js($archive->title),
                                filename: @js($archive->original_filename),
                                extension: @js(strtoupper($archive->extension)),
                                size: @js(\App\Support\ByteFormatter::format($archive->file_size_bytes)),
                                previewType: @js($previewType),
                                previewUrl: @js($previewUrl),
                                downloadUrl: @js($canDownload ? route('student.archives.download', $archive) : '')
                            })"
                            class="inline-flex min-w-[calc(50%-0.25rem)] flex-1 items-center justify-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900 sm:min-w-0 sm:flex-initial"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <span>Layar Penuh</span>
                        </button>
                    @endif

                    @if ($canDownload)
                        <a
                            href="{{ route('student.archives.download', $archive) }}"
                            class="inline-flex min-w-[calc(50%-0.25rem)] flex-1 items-center justify-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 sm:min-w-0 sm:flex-initial"
                        >
                            Unduh File
                        </a>
                    @elseif (! $isOwner)
                        <span class="min-w-[calc(50%-0.25rem)] flex-1 rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-2 text-center text-xs font-medium text-neutral-500 sm:min-w-0 sm:flex-initial">
                            Lihat detail saja
                        </span>
                    @endif

                    @if ($canFavorite)
                        <x-favorite-button
                            :url="route('student.archives.favorite.toggle', $archive)"
                            :favorited="$isFavorited"
                            :compact="false"
                            :full-width="true"
                        />
                    @endif

                    <button
                        type="button"
                        @click="copyLink(@js(route('student.archives.show', $archive)))"
                        class="min-w-[calc(50%-0.25rem)] flex-1 rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-center text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 sm:min-w-0 sm:flex-initial"
                    >
                        <span x-text="copied ? 'Link Tersalin!' : 'Salin Link'">Salin Link</span>
                    </button>
                </div>
            </div>

            @if ($archive->moderation_status === \App\Enums\ModerationStatus::UnderReview)
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-800">
                    Arsip ini sedang dalam peninjauan moderasi Administrator. Perubahan metadata, penggantian file, dan penghapusan sementara dikunci hingga peninjauan selesai.
                </div>
            @elseif ($archive->moderation_status === \App\Enums\ModerationStatus::Unpublished && $archive->moderation_note)
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">
                    <p class="font-semibold text-red-700">Catatan Moderasi Administrator:</p>
                    <p class="mt-1">{{ $archive->moderation_note }}</p>
                </div>
            @endif

            @if ($archive->description)
                <div class="mt-6">
                    <h2 class="text-xs font-semibold text-neutral-500 uppercase">Deskripsi</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-neutral-700">{{ $archive->description }}</p>
                </div>
            @endif

            <dl class="mt-6 grid grid-cols-1 gap-4 rounded-xl border border-neutral-200 bg-neutral-50 p-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-neutral-500">Kategori</dt>
                    <dd class="mt-0.5 font-medium text-neutral-900">{{ $archive->category?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Mata Kuliah</dt>
                    <dd class="mt-0.5 font-medium text-neutral-900">
                        {{ $archive->subject?->name ?? $archive->custom_subject_name ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Semester &amp; Tahun Akademik</dt>
                    <dd class="mt-0.5 font-medium text-neutral-900">
                        {{ $archive->semester?->name ?? '-' }} · {{ $archive->academic_year }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Pemilik Arsip</dt>
                    <dd class="mt-0.5 font-medium text-neutral-900">
                        {{ $archive->user?->name ?? '-' }}
                        @if ($archive->user?->studentProfile)
                            <span class="block text-xs font-normal text-neutral-500">
                                {{ $archive->user->studentProfile->study_program }} · Angkatan {{ $archive->user->studentProfile->cohort_year }}
                            </span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Format &amp; Ukuran File</dt>
                    <dd class="mt-0.5 text-neutral-800">
                        {{ strtoupper($archive->extension) }} ({{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }})
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-neutral-500">Diunggah pada</dt>
                    <dd class="mt-0.5 text-neutral-800">
                        {{ $archive->created_at?->format('d M Y, H:i') }} WIB · {{ $archive->download_count }} unduhan
                    </dd>
                </div>
            </dl>

            @if ($isOwner && ($canUpdate || $canDelete))
                <div class="mt-6 flex flex-col-reverse gap-2.5 border-t border-neutral-200 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    @if ($canUpdate)
                        <a
                            href="{{ route('student.archives.edit', $archive) }}"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-4 py-2 text-center text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 sm:w-auto"
                        >
                            Edit Metadata &amp; Ganti File
                        </a>
                    @endif

                    @if ($canDelete)
                        <button
                            type="button"
                            @click="$dispatch('open-confirm-modal', {
                                title: 'Pindahkan Arsip ke Sampah?',
                                message: 'Arsip ini akan dipindahkan ke Sampah dan masih bisa dipulihkan dalam 30 hari sebelum terhapus permanen.',
                                itemLabel: @js($archive->title),
                                confirmText: 'Pindahkan ke Sampah',
                                action: @js(route('student.archives.destroy', $archive)),
                                method: 'DELETE'
                            })"
                            class="w-full rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-center text-xs font-medium text-red-700 transition hover:bg-red-100 sm:w-auto"
                        >
                            Hapus ke Sampah
                        </button>
                    @endif
                </div>
            @endif
            @if ($canReport)
                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-5">
                    <p class="text-xs text-neutral-500">
                        Menemukan konten yang melanggar ketentuan kampus?
                    </p>
                    @if ($hasPendingReport)
                        <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                            Sudah Dilaporkan · Menunggu Tinjauan
                        </span>
                    @else
                        <button
                            type="button"
                            @click="$dispatch('open-report-modal', { url: @js(route('student.archives.report', $archive)), title: @js($archive->title) })"
                            class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-medium text-red-700 transition hover:bg-red-100"
                        >
                            Laporkan Arsip
                        </button>
                    @endif
                </div>
            @endif
        </section>

        {{-- Inline File Preview Card --}}
        @if ($canPreview)
            <section
                x-data="{
                    loading: true,
                    error: '',
                    data: null,
                    activeSheetIndex: 0,
                    async init() {
                        try {
                            this.data = await window.arsipPreview.load(@js($previewType), @js($previewUrl));
                        } catch (e) {
                            this.error = e?.message || 'Gagal memuat pratinjau file.';
                        } finally {
                            this.loading = false;
                        }
                    }
                }"
                class="overflow-hidden rounded-xl border border-neutral-200 bg-white"
            >
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 px-5 py-3.5 sm:px-6">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold text-neutral-900">Pratinjau File</h2>
                        <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-indigo-700">
                            {{ strtoupper($archive->extension) }}
                        </span>
                    </div>

                    <button
                        type="button"
                        @click="$dispatch('open-archive-preview', {
                            title: @js($archive->title),
                            filename: @js($archive->original_filename),
                            extension: @js(strtoupper($archive->extension)),
                            size: @js(\App\Support\ByteFormatter::format($archive->file_size_bytes)),
                            previewType: @js($previewType),
                            previewUrl: @js($previewUrl),
                            downloadUrl: @js($canDownload ? route('student.archives.download', $archive) : '')
                        })"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h6v6" />
                            <path d="M9 21H3v-6" />
                            <path d="M21 3l-7 7" />
                            <path d="M3 21l7-7" />
                        </svg>
                        <span>Perbesar</span>
                    </button>
                </div>

                <div class="bg-neutral-50 p-3 sm:p-5">
                    <template x-if="loading">
                        <div class="flex h-72 flex-col items-center justify-center gap-2.5 text-xs text-neutral-500">
                            <svg class="h-6 w-6 animate-spin text-indigo-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                            </svg>
                            <span>Memuat pratinjau file...</span>
                        </div>
                    </template>

                    <template x-if="!loading && error">
                        <div class="rounded-xl border border-red-200 bg-red-50 p-5 text-center text-xs text-red-700" x-text="error"></div>
                    </template>

                    <template x-if="!loading && data && data.type === 'pdf'">
                        <iframe
                            :src="data.url"
                            class="h-130 w-full rounded-xl border border-neutral-200 bg-white"
                            title="Pratinjau Dokumen PDF"
                        ></iframe>
                    </template>

                    <template x-if="!loading && data && data.type === 'image'">
                        <div class="flex max-h-130 items-center justify-center overflow-auto">
                            <img
                                :src="data.url"
                                alt="{{ $archive->title }}"
                                class="max-h-122.5 rounded-xl border border-neutral-200 bg-white object-contain"
                            >
                        </div>
                    </template>

                    <template x-if="!loading && data && data.type === 'text'">
                        <div class="space-y-2.5">
                            <template x-if="data.truncated">
                                <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                                    Menampilkan 256 KB pertama. Unduh file untuk membaca seluruh isi.
                                </p>
                            </template>
                            <pre
                                class="max-h-120 overflow-auto rounded-xl border border-neutral-200 bg-white p-4 font-mono text-xs leading-relaxed whitespace-pre-wrap text-neutral-800"
                                x-text="data.content"
                            ></pre>
                        </div>
                    </template>

                    <template x-if="!loading && data && data.type === 'zip'">
                        <div class="space-y-2.5">
                            <p class="text-xs text-neutral-600">
                                Isi arsip ZIP (<span class="font-semibold text-neutral-900" x-text="data.total_entries"></span> item — tanpa ekstraksi):
                            </p>
                            <div class="max-h-105 overflow-auto rounded-xl border border-neutral-200 bg-white">
                                <table class="w-full text-left text-xs">
                                    <thead class="sticky top-0 border-b border-neutral-200 bg-neutral-50 font-medium text-neutral-500">
                                        <tr>
                                            <th class="px-4 py-2.5">Nama File / Folder</th>
                                            <th class="w-28 px-4 py-2.5 text-right">Ukuran</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-100">
                                        <template x-for="(entry, idx) in data.entries" :key="idx">
                                            <tr>
                                                <td class="px-4 py-2 font-mono text-neutral-800">
                                                    <span x-show="entry.is_dir" aria-hidden="true">📁 </span>
                                                    <span x-show="!entry.is_dir" aria-hidden="true">📄 </span>
                                                    <span class="break-all" x-text="entry.name"></span>
                                                </td>
                                                <td class="px-4 py-2 text-right whitespace-nowrap text-neutral-500 tabular-nums" x-text="entry.size_formatted"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    <template x-if="!loading && data && data.type === 'docx'">
                        <div class="max-h-135 overflow-auto rounded-xl border border-neutral-200 bg-white p-5 sm:p-8">
                            <div class="docx-preview-body" x-html="data.html"></div>
                        </div>
                    </template>

                    <template x-if="!loading && data && data.type === 'xlsx'">
                        <div class="space-y-3">
                            <template x-if="data.sheets && data.sheets.length > 0">
                                <div class="space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <template x-for="(sheet, idx) in data.sheets" :key="idx">
                                            <button
                                                type="button"
                                                @click="activeSheetIndex = idx"
                                                :class="activeSheetIndex === idx
                                                    ? 'bg-neutral-900 text-white'
                                                    : 'border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900'"
                                                class="rounded-lg px-3 py-1 text-xs font-medium transition"
                                                x-text="sheet.name"
                                            ></button>
                                        </template>
                                    </div>
                                    <div class="max-h-115 overflow-auto rounded-xl border border-neutral-200 bg-white">
                                        <table class="w-full border-collapse text-left text-xs">
                                            <tbody>
                                                <template x-for="(row, rIdx) in data.sheets[activeSheetIndex].rows" :key="rIdx">
                                                    <tr :class="rIdx === 0 ? 'bg-neutral-50 font-semibold text-neutral-900' : 'text-neutral-700'">
                                                        <td class="w-10 border-r border-b border-neutral-200 bg-neutral-50 px-2 py-1.5 text-right font-mono text-[11px] text-neutral-400" x-text="rIdx + 1"></td>
                                                        <template x-for="(cell, cIdx) in row" :key="cIdx">
                                                            <td class="max-w-xs border-r border-b border-neutral-200 px-3 py-1.5 whitespace-pre-wrap" x-text="cell"></td>
                                                        </template>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </section>
        @elseif ($canDownload)
            <section class="rounded-xl border border-neutral-200 bg-white p-5 text-center">
                <p class="text-xs font-medium text-neutral-700">
                    Format <span class="font-mono font-semibold">.{{ strtolower($archive->extension) }}</span> belum mendukung pratinjau langsung di browser.
                </p>
                <p class="mt-1 text-xs text-neutral-500">
                    Silakan klik tombol <strong>Unduh File</strong> di atas untuk membuka file pada aplikasi lokal Anda.
                </p>
            </section>
        @else
            <section class="rounded-xl border border-neutral-200 bg-white p-5 text-center">
                <p class="text-xs text-neutral-500">
                    Pemilik arsip membatasi akses hanya untuk melihat detail metadata (pratinjau dan pengunduhan dinonaktifkan).
                </p>
            </section>
        @endif
    </div>

    <x-report-archive-modal />
@endsection
