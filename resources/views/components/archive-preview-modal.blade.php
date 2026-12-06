<div
    x-data="{
        open: false,
        loading: false,
        error: '',
        meta: null,
        data: null,
        imageZoom: 100,
        activeSheetIndex: 0,
        async openPreview(detail) {
            this.open = true;
            this.loading = true;
            this.error = '';
            this.data = null;
            this.imageZoom = 100;
            this.activeSheetIndex = 0;
            this.meta = {
                title: detail.title || 'Pratinjau Arsip',
                filename: detail.filename || '',
                extension: detail.extension || '',
                size: detail.size || '',
                previewType: detail.previewType || 'none',
                previewUrl: detail.previewUrl || '',
                downloadUrl: detail.downloadUrl || '',
            };

            try {
                this.data = await window.arsipPreview.load(this.meta.previewType, this.meta.previewUrl);
            } catch (e) {
                this.error = e?.message || 'Gagal memuat pratinjau file.';
            } finally {
                this.loading = false;
            }
        },
        close() {
            this.open = false;
            this.data = null;
        },
        zoomIn() {
            this.imageZoom = Math.min(250, this.imageZoom + 25);
        },
        zoomOut() {
            this.imageZoom = Math.max(50, this.imageZoom - 25);
        },
    }"
    @open-archive-preview.window="openPreview($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    style="display: none;"
    class="!mt-0 fixed inset-0 z-60 flex items-center justify-center bg-neutral-900/60 p-2 sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="archive-preview-modal-title"
>
    <div
        @click.outside="close()"
        class="flex h-[88vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
    >
        {{-- Modal Header --}}
        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-neutral-200 px-4 py-3 sm:px-6">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <h2 id="archive-preview-modal-title" class="truncate text-sm font-semibold text-neutral-900 sm:text-base" x-text="meta?.title"></h2>
                    <span
                        x-show="meta?.extension"
                        class="shrink-0 rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 font-mono text-[10px] font-semibold text-indigo-700"
                        x-text="meta?.extension"
                    ></span>
                </div>
                <p class="mt-0.5 truncate text-xs text-neutral-500">
                    <span x-text="meta?.filename"></span>
                    <template x-if="meta?.size">
                        <span> · <span x-text="meta?.size"></span></span>
                    </template>
                </p>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                {{-- Image Zoom Controls --}}
                <template x-if="!loading && data && data.type === 'image'">
                    <div class="inline-flex items-center gap-0.5 rounded-lg border border-neutral-200 bg-neutral-50 p-0.5 text-xs sm:gap-1">
                        <button type="button" @click="zoomOut()" class="rounded px-2 py-1 text-neutral-600 hover:bg-white hover:text-neutral-900" aria-label="Perkecil">−</button>
                        <button type="button" @click="imageZoom = 100" class="px-1 font-mono text-[10px] text-neutral-700 sm:px-1.5 sm:text-[11px]" x-text="imageZoom + '%'"></button>
                        <button type="button" @click="zoomIn()" class="rounded px-2 py-1 text-neutral-600 hover:bg-white hover:text-neutral-900" aria-label="Perbesar">+</button>
                    </div>
                </template>

                {{-- Open PDF in New Tab --}}
                <template x-if="!loading && data && data.type === 'pdf'">
                    <a
                        :href="data.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="hidden rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 sm:inline-flex"
                    >
                        Tab Baru
                    </a>
                </template>

                <template x-if="meta?.downloadUrl">
                    <a
                        :href="meta.downloadUrl"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-3.5 py-1.5 text-xs font-medium text-white transition hover:bg-neutral-800"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                            <polyline points="7 10 12 15 17 10" />
                            <line x1="12" x2="12" y1="15" y2="3" />
                        </svg>
                        <span>Unduh</span>
                    </a>
                </template>

                <button
                    type="button"
                    @click="close()"
                    class="rounded-lg p-1.5 text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700"
                    aria-label="Tutup pratinjau"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Modal Content --}}
        <div class="flex-1 overflow-auto bg-neutral-50 p-3 sm:p-5">
            {{-- Loading --}}
            <template x-if="loading">
                <div class="flex h-full flex-col items-center justify-center gap-3 text-xs text-neutral-500">
                    <svg class="h-7 w-7 animate-spin text-indigo-600" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z" />
                    </svg>
                    <span>Memuat pratinjau file...</span>
                </div>
            </template>

            {{-- Error --}}
            <template x-if="!loading && error">
                <div class="mx-auto mt-12 max-w-md rounded-2xl border border-red-200 bg-red-50 p-6 text-center">
                    <p class="text-sm font-semibold text-red-700">Pratinjau tidak dapat ditampilkan</p>
                    <p class="mt-1.5 text-xs text-red-600" x-text="error"></p>
                    <template x-if="meta?.downloadUrl">
                        <a
                            :href="meta.downloadUrl"
                            class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800"
                        >
                            Unduh File Langsung
                        </a>
                    </template>
                </div>
            </template>

            {{-- 1. PDF Viewer --}}
            <template x-if="!loading && data && data.type === 'pdf'">
                <div class="h-full w-full">
                    <iframe
                        :src="data.url"
                        class="h-full w-full rounded-xl border border-neutral-200 bg-white"
                        title="Pratinjau Dokumen PDF"
                    ></iframe>
                </div>
            </template>

            {{-- 2. Image Viewer --}}
            <template x-if="!loading && data && data.type === 'image'">
                <div class="flex min-h-full items-center justify-center overflow-auto">
                    <img
                        :src="data.url"
                        :alt="meta?.title || 'Pratinjau gambar'"
                        :style="'width: ' + imageZoom + '%; max-width: ' + (imageZoom > 100 ? 'none' : '100%') + ';'"
                        class="rounded-xl border border-neutral-200 bg-white object-contain shadow-xs transition-[width] duration-150"
                    >
                </div>
            </template>

            {{-- 3. Plain Text (.txt) Viewer --}}
            <template x-if="!loading && data && data.type === 'text'">
                <div class="mx-auto max-w-4xl space-y-3">
                    <template x-if="data.truncated">
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800">
                            File teks berukuran besar — hanya menampilkan 256 KB pertama. Unduh file untuk membaca keseluruhan isi.
                        </div>
                    </template>
                    <pre
                        class="overflow-x-auto rounded-xl border border-neutral-200 bg-white p-5 font-mono text-xs leading-relaxed whitespace-pre-wrap text-neutral-800"
                        x-text="data.content"
                    ></pre>
                </div>
            </template>

            {{-- 4. ZIP Archive Contents Inspector --}}
            <template x-if="!loading && data && data.type === 'zip'">
                <div class="mx-auto max-w-4xl space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-neutral-200 bg-white px-4 py-3 text-xs">
                        <span class="font-medium text-neutral-800">
                            Daftar isi arsip ZIP (<span x-text="data.total_entries"></span> item)
                        </span>
                        <span class="text-neutral-500">Pratinjau aman tanpa ekstraksi</span>
                    </div>

                    <template x-if="data.truncated">
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800">
                            Menampilkan 200 item pertama dari total <span x-text="data.total_entries"></span> item di dalam ZIP.
                        </div>
                    </template>

                    <div class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
                        <template x-if="!data.entries || data.entries.length === 0">
                            <p class="p-6 text-center text-xs text-neutral-500">Tidak ada file yang terbaca di dalam arsip ZIP ini.</p>
                        </template>
                        <template x-if="data.entries && data.entries.length > 0">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-neutral-200 bg-neutral-50 font-medium text-neutral-500">
                                    <tr>
                                        <th class="px-4 py-2.5">Nama File / Folder</th>
                                        <th class="w-28 px-4 py-2.5 text-right">Ukuran</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-100">
                                    <template x-for="(entry, idx) in data.entries" :key="idx">
                                        <tr class="hover:bg-neutral-50/70">
                                            <td class="px-4 py-2 font-mono text-neutral-800">
                                                <div class="flex items-center gap-2">
                                                    <span x-show="entry.is_dir" class="text-amber-600" aria-hidden="true">📁</span>
                                                    <span x-show="!entry.is_dir" class="text-neutral-400" aria-hidden="true">📄</span>
                                                    <span class="break-all" x-text="entry.name"></span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-2 text-right whitespace-nowrap text-neutral-500 tabular-nums" x-text="entry.size_formatted"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </template>
                    </div>
                </div>
            </template>

            {{-- 5. Word (.docx) Document Viewer --}}
            <template x-if="!loading && data && data.type === 'docx'">
                <div class="mx-auto max-w-3xl rounded-2xl border border-neutral-200 bg-white p-6 shadow-xs sm:p-10">
                    <div class="docx-preview-body" x-html="data.html"></div>
                </div>
            </template>

            {{-- 6. Excel (.xlsx) Spreadsheet Viewer --}}
            <template x-if="!loading && data && data.type === 'xlsx'">
                <div class="space-y-3">
                    <template x-if="!data.sheets || data.sheets.length === 0">
                        <div class="rounded-xl border border-neutral-200 bg-white p-8 text-center text-xs text-neutral-500">
                            File Excel ini tidak memiliki lembar kerja (sheet) yang dapat ditampilkan.
                        </div>
                    </template>

                    <template x-if="data.sheets && data.sheets.length > 0">
                        <div class="space-y-3">
                            {{-- Sheet Tabs --}}
                            <div class="no-scrollbar flex flex-nowrap items-center gap-1.5 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0">
                                <template x-for="(sheet, idx) in data.sheets" :key="idx">
                                    <button
                                        type="button"
                                        @click="activeSheetIndex = idx"
                                        :class="activeSheetIndex === idx
                                            ? 'bg-neutral-900 text-white'
                                            : 'border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900'"
                                        class="shrink-0 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-medium transition"
                                        x-text="sheet.name"
                                    ></button>
                                </template>
                            </div>

                            <template x-if="data.sheets[activeSheetIndex]?.truncated">
                                <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs text-amber-800">
                                    Menampilkan 400 baris pertama dari <span x-text="data.sheets[activeSheetIndex].totalRows"></span> baris. Unduh file untuk melihat seluruh data.
                                </div>
                            </template>

                            <div class="overflow-auto rounded-xl border border-neutral-200 bg-white">
                                <template x-if="!data.sheets[activeSheetIndex]?.rows?.length">
                                    <p class="p-6 text-center text-xs text-neutral-500">Sheet ini kosong.</p>
                                </template>
                                <template x-if="data.sheets[activeSheetIndex]?.rows?.length">
                                    <table class="w-full border-collapse text-left text-xs">
                                        <tbody>
                                            <template x-for="(row, rIdx) in data.sheets[activeSheetIndex].rows" :key="rIdx">
                                                <tr :class="rIdx === 0 ? 'bg-neutral-50 font-semibold text-neutral-900' : 'hover:bg-neutral-50/70 text-neutral-700'">
                                                    <td class="w-10 border-r border-b border-neutral-200 bg-neutral-50 px-2.5 py-1.5 text-right font-mono text-[11px] text-neutral-400 select-none" x-text="rIdx + 1"></td>
                                                    <template x-for="(cell, cIdx) in row" :key="cIdx">
                                                        <td class="max-w-xs border-r border-b border-neutral-200 px-3 py-1.5 whitespace-pre-wrap" x-text="cell"></td>
                                                    </template>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
