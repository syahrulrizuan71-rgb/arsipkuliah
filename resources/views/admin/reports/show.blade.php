@extends('layouts.admin')

@section('title', 'Detail Laporan Arsip — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Laporan Arsip / Detail')

@section('content')
    @php
        $statusBadgeClass = match ($report->status) {
            \App\Enums\ReportStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
            \App\Enums\ReportStatus::ActionTaken => 'border-red-200 bg-red-50 text-red-700',
            default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
        };
        $initialUnpublishNote = old('decision') === 'unpublish' ? (string) old('admin_note', '') : '';
    @endphp

    <div
        x-data="{
            unpublishModalOpen: false,
            unpublishNote: @js($initialUnpublishNote),
            unpublishClientError: '',
            openUnpublishModal() {
                if (this.unpublishNote.trim().length < 5) {
                    this.unpublishClientError = 'Alasan moderasi wajib diisi (minimal 5 karakter) sebelum menarik arsip.';
                    return;
                }
                this.unpublishClientError = '';
                this.unpublishModalOpen = true;
            },
        }"
        @keydown.escape.window="unpublishModalOpen = false"
    >
        <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a
                    href="{{ route('admin.reports.index', ['status' => $report->status->value]) }}"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-neutral-900"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    <span>Kembali ke Daftar Laporan</span>
                </a>
                <h1 class="mt-2 text-xl font-semibold text-neutral-900">Tinjauan Laporan Arsip #{{ $report->id }}</h1>
            </div>

            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-medium {{ $statusBadgeClass }}">
                {{ $report->status->label() }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Left Column: Report Info & Archive Metadata --}}
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Informasi Laporan</h2>

                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-neutral-500">Pelapor</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">
                                {{ $report->reporter?->name ?? 'Akun Dihapus' }}
                                @if ($report->reporter?->studentProfile)
                                    <span class="block text-xs font-normal text-neutral-500">
                                        {{ $report->reporter->studentProfile->nim }} · {{ $report->reporter->studentProfile->study_program }}
                                    </span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Alasan Pelaporan</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">
                                {{ $reasonLabels[$report->reason_category] ?? $report->reason_category }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Waktu Dilaporkan</dt>
                            <dd class="mt-0.5 text-neutral-700">{{ $report->created_at?->format('d M Y, H:i') }} WIB</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Status Laporan</dt>
                            <dd class="mt-0.5 text-neutral-700">{{ $report->status->label() }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-neutral-200 pt-4">
                        <p class="text-xs text-neutral-500">Keterangan Tambahan Pelapor</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-neutral-700">
                            {{ $report->description ?: 'Tidak ada keterangan tambahan.' }}
                        </p>
                    </div>

                    @if ($report->status !== \App\Enums\ReportStatus::Pending)
                        <div class="mt-4 rounded-lg border border-neutral-200 bg-neutral-50 p-4 text-xs">
                            <p class="font-semibold text-neutral-800">Hasil Keputusan Moderasi</p>
                            <p class="mt-1 text-neutral-600">
                                Diproses oleh <strong>{{ $report->handler?->name ?? 'Administrator' }}</strong>
                                @if ($report->handled_at)
                                    pada {{ $report->handled_at->format('d M Y, H:i') }} WIB
                                @endif
                            </p>
                            @if ($report->status === \App\Enums\ReportStatus::ActionTaken && $report->archive?->moderation_note)
                                <p class="mt-2 whitespace-pre-line text-neutral-700">
                                    <strong>Alasan Penarikan (Pemilik Arsip):</strong> {{ $report->archive->moderation_note }}
                                </p>
                            @endif
                            @if ($report->admin_note)
                                <p class="mt-1.5 whitespace-pre-line text-neutral-700">
                                    <strong>Pesan ke Pelapor:</strong> {{ $report->admin_note }}
                                </p>
                            @endif
                        </div>
                    @endif
                </section>

                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-neutral-800">Arsip yang Dilaporkan</h2>
                            <p class="mt-0.5 text-xs text-neutral-500">
                                Metadata arsip publik yang masuk dalam antrean moderasi.
                            </p>
                        </div>

                        @if ($canDownloadForReview && $archive)
                            @php
                                $reportPreviewType = app(\App\Services\ArchivePreviewService::class)->previewType($archive->extension);
                            @endphp
                            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center">
                                @if ($reportPreviewType !== 'none')
                                    <button
                                        type="button"
                                        @click="$dispatch('open-archive-preview', {
                                            title: @js($archive->title),
                                            filename: @js($archive->original_filename),
                                            extension: @js(strtoupper($archive->extension)),
                                            size: @js(\App\Support\ByteFormatter::format($archive->file_size_bytes)),
                                            previewType: @js($reportPreviewType),
                                            previewUrl: @js(route('student.archives.preview', $archive)),
                                            downloadUrl: @js(route('student.archives.download', $archive))
                                        })"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900 sm:w-auto"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <span>Pratinjau File</span>
                                    </button>
                                @endif

                                <a
                                    href="{{ route('student.archives.download', $archive) }}"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                        <polyline points="7 10 12 15 17 10" />
                                        <line x1="12" x2="12" y1="15" y2="3" />
                                    </svg>
                                    <span>Unduh File untuk Tinjauan</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    @if ($archive)
                        @if ($archive->trashed())
                            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                                Arsip ini saat ini berada di Sampah (Trash).
                            </div>
                        @endif

                        <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-neutral-500">Judul Arsip</dt>
                                <dd class="mt-0.5 font-medium text-neutral-900">{{ $archive->title }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-neutral-500">Pemilik Arsip</dt>
                                <dd class="mt-0.5 font-medium text-neutral-900">
                                    {{ $archive->user?->name ?? '-' }}
                                    @if ($archive->user?->studentProfile)
                                        <span class="block text-xs font-normal text-neutral-500">
                                            {{ $archive->user->studentProfile->nim }} · {{ $archive->user->studentProfile->study_program }}
                                        </span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-neutral-500">Kategori</dt>
                                <dd class="mt-0.5 text-neutral-700">{{ $archive->category?->name ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-neutral-500">Mata Kuliah</dt>
                                <dd class="mt-0.5 text-neutral-700">{{ $archive->subject?->name ?? $archive->custom_subject_name ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-neutral-500">Semester &amp; Tahun Akademik</dt>
                                <dd class="mt-0.5 text-neutral-700">
                                    {{ $archive->semester?->name ?? '-' }}
                                    @if ($archive->academic_year)
                                        · {{ $archive->academic_year }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-neutral-500">File &amp; Ukuran</dt>
                                <dd class="mt-0.5 text-neutral-700">
                                    <span class="break-all">{{ $archive->original_filename }}</span>
                                    <span class="block text-xs text-neutral-500">
                                        {{ strtoupper($archive->extension) }} · {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}
                                    </span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs text-neutral-500">Visibilitas &amp; Moderasi</dt>
                                <dd class="mt-0.5 text-neutral-700">
                                    {{ $archive->visibility->label() }} · {{ $archive->moderation_status->label() }}
                                </dd>
                            </div>
                        </dl>

                        @if ($archive->description)
                            <div class="mt-4 border-t border-neutral-200 pt-4">
                                <p class="text-xs text-neutral-500">Deskripsi Arsip</p>
                                <p class="mt-1 whitespace-pre-line text-sm text-neutral-700">{{ $archive->description }}</p>
                            </div>
                        @endif

                        <p class="mt-4 text-xs text-neutral-500">
                            @if ($canDownloadForReview)
                                Akses unduh file diberikan khusus selama arsip berstatus <strong>Dalam Peninjauan</strong>. Setelah keputusan diambil, akses otomatis dicabut.
                            @else
                                Akses unduh file ditutup karena arsip tidak lagi berstatus Dalam Peninjauan.
                            @endif
                        </p>
                    @else
                        <p class="mt-4 text-xs text-neutral-500">Arsip sudah dihapus secara permanen dari sistem.</p>
                    @endif
                </section>
            </div>

            {{-- Right Column: Moderation Decision Forms --}}
            <div class="space-y-6">
                @if ($report->status === \App\Enums\ReportStatus::Pending)
                    {{-- Decision 1: Dismiss --}}
                    <section class="rounded-xl border border-neutral-200 bg-white p-6">
                        <h2 class="text-sm font-semibold text-neutral-800">Tolak Laporan</h2>
                        <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                            Gunakan opsi ini jika arsip tidak melanggar aturan. Status moderasi arsip akan dikembalikan ke <strong>Normal</strong> bila tidak ada laporan aktif lain.
                        </p>

                        <form method="POST" action="{{ route('admin.reports.moderate', $report) }}" class="mt-4 space-y-3">
                            @csrf
                            <input type="hidden" name="decision" value="dismiss">

                            <div>
                                <label for="dismiss_note" class="block text-xs font-medium text-neutral-700">
                                    Catatan untuk Pelapor (Opsional)
                                </label>
                                <textarea
                                    id="dismiss_note"
                                    name="admin_note"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Jelaskan singkat mengapa laporan ditolak (hanya dilihat pelapor)..."
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                                >{{ old('decision') === 'dismiss' ? old('admin_note') : '' }}</textarea>
                            </div>

                            <button
                                type="submit"
                                class="w-full rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-800 transition hover:bg-neutral-50"
                            >
                                Tolak Laporan (Kembalikan Normal)
                            </button>
                        </form>
                    </section>

                    {{-- Decision 2: Unpublish (Modal Confirmation Required) --}}
                    <section class="rounded-xl border border-red-200 bg-white p-6">
                        <h2 class="text-sm font-semibold text-red-700">Unpublish dari Katalog Publik</h2>
                        <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                            Arsip akan dipaksa menjadi <strong>Privat</strong> dengan status <strong>Di-unpublish</strong>. Alasan di bawah ditujukan untuk <strong>pemilik arsip</strong>, sedangkan pelapor otomatis menerima pesan tindak lanjut.
                        </p>

                        <div class="mt-4 space-y-3">
                            <div>
                                <label for="unpublish_note" class="block text-xs font-medium text-neutral-700">
                                    Alasan Penarikan untuk Pemilik Arsip <span class="text-red-600">*</span>
                                </label>
                                <textarea
                                    id="unpublish_note"
                                    x-model="unpublishNote"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Contoh: File tidak sesuai deskripsi mata kuliah atau mengandung konten spam (minimal 5 karakter)..."
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                                ></textarea>
                                <p class="mt-1 text-[11px] text-neutral-400">
                                    Pemilik arsip hanya melihat alasan ini. Pelapor otomatis mendapat ucapan terima kasih beserta alasannya.
                                </p>

                                <p x-show="unpublishClientError" x-text="unpublishClientError" class="mt-1 text-xs text-red-600" style="display: none;"></p>

                                @error('admin_note')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="button"
                                @click="openUnpublishModal()"
                                class="w-full rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700"
                            >
                                Unpublish Arsip
                            </button>
                        </div>
                    </section>
                @else
                    <section class="rounded-xl border border-neutral-200 bg-white p-6">
                        <h2 class="text-sm font-semibold text-neutral-800">Laporan Telah Diselesaikan</h2>
                        <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                            Tidak ada tindakan lanjutan yang diperlukan untuk laporan ini.
                        </p>
                    </section>
                @endif
            </div>
        </div>
        </div>

        {{-- Destructive Confirmation Modal: Unpublish Archive (No window.confirm) --}}
        <div
            x-show="unpublishModalOpen"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="unpublish-modal-title"
        >
            <div @click.outside="unpublishModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <h2 id="unpublish-modal-title" class="text-base font-semibold text-neutral-900">
                    Konfirmasi Unpublish Arsip
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-neutral-600">
                    Arsip <strong>{{ $archive?->title ?? 'ini' }}</strong> akan ditarik dari Katalog Publik dan dipaksa menjadi Privat. Seluruh laporan aktif pada arsip ini akan ditandai selesai dengan tindakan.
                </p>

                <div class="mt-3 rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-xs text-neutral-700">
                    <span class="block text-[11px] font-medium text-neutral-500">Alasan penarikan yang akan dilihat pemilik arsip:</span>
                    <p class="mt-1 whitespace-pre-line" x-text="unpublishNote"></p>
                </div>
                <p class="mt-2 text-[11px] text-neutral-500">
                    Pelapor akan otomatis menerima notifikasi terima kasih beserta alasan penarikan ini.
                </p>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-2.5">
                    <button
                        type="button"
                        @click="unpublishModalOpen = false"
                        class="w-full rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50 sm:w-auto"
                    >
                        Batal
                    </button>
                    <form method="POST" action="{{ route('admin.reports.moderate', $report) }}" class="w-full sm:w-auto">
                        @csrf
                        <input type="hidden" name="decision" value="unpublish">
                        <input type="hidden" name="admin_note" :value="unpublishNote">
                        <button
                            type="submit"
                            class="w-full rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700 sm:w-auto"
                        >
                            Ya, Unpublish Arsip
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
