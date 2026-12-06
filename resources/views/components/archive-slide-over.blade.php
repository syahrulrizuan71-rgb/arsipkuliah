<div
    x-data="{
        open: false,
        loading: false,
        favoriteBusy: false,
        error: '',
        copied: false,
        archive: null,
        async openDetail(url) {
            this.open = true;
            this.loading = true;
            this.error = '';
            this.copied = false;
            this.archive = null;

            try {
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (!res.ok) {
                    throw new Error('Gagal memuat detail arsip.');
                }
                this.archive = await res.json();
            } catch (e) {
                this.error = e.message || 'Terjadi kesalahan saat memuat detail arsip.';
            } finally {
                this.loading = false;
            }
        },
        async copyShareLink() {
            if (!this.archive?.share_url) return;
            const ok = await window.arsipCopyText(this.archive.share_url);
            if (ok) {
                this.copied = true;
                this.$dispatch('notify', { message: 'Link arsip berhasil disalin' });
                setTimeout(() => this.copied = false, 2000);
            } else {
                this.$dispatch('notify', { message: 'Gagal menyalin link arsip.', type: 'error' });
            }
        },
        async toggleFavorite() {
            if (!this.archive?.favorite_url || this.favoriteBusy) return;
            this.favoriteBusy = true;
            try {
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const res = await fetch(this.archive.favorite_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!res.ok) throw new Error('Gagal memperbarui favorit.');
                const data = await res.json();
                this.archive.is_favorited = Boolean(data.favorited);
                this.$dispatch('notify', { message: data.message, type: 'success' });
            } catch (e) {
                this.$dispatch('notify', { message: e.message || 'Gagal memperbarui favorit.', type: 'error' });
            } finally {
                this.favoriteBusy = false;
            }
        }
    }"
    @open-archive-detail.window="openDetail($event.detail.url)"
    @keydown.escape.window="open = false"
    x-show="open"
    style="display: none;"
    class="!mt-0 fixed inset-0 z-50 flex justify-end bg-neutral-900/40"
    role="dialog"
    aria-modal="true"
    aria-labelledby="slideover-title"
>
    <div
        @click.outside="open = false"
        x-show="open"
        x-transition:enter="transition ease-out duration-200 transform"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="flex h-full w-full max-w-md flex-col border-l border-neutral-200 bg-white shadow-xl"
    >
        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4">
            <h2 id="slideover-title" class="text-sm font-semibold text-neutral-900">
                Detail Arsip
            </h2>
            <div class="flex items-center gap-1.5">
                <template x-if="!loading && archive && archive.can_favorite">
                    <button
                        type="button"
                        @click="toggleFavorite()"
                        :disabled="favoriteBusy"
                        :title="archive.is_favorited ? 'Hapus dari Favorit' : 'Tandai Favorit'"
                        :class="archive.is_favorited
                            ? 'border-amber-200 bg-amber-50 text-amber-600'
                            : 'border-neutral-200 bg-white text-neutral-500 hover:text-neutral-900'"
                        class="rounded-lg border p-1.5 transition"
                    >
                        <svg
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            :fill="archive.is_favorited ? 'currentColor' : 'none'"
                            stroke="currentColor"
                            stroke-width="1.75"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                        </svg>
                    </button>
                </template>

                <button
                    type="button"
                    @click="open = false"
                    class="rounded-lg p-1.5 text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700"
                    aria-label="Tutup panel detail"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Body --}}
        <div class="flex-1 overflow-y-auto px-6 py-5">
            <template x-if="loading">
                <div class="space-y-4 animate-pulse">
                    <div class="h-5 w-3/4 rounded bg-neutral-200"></div>
                    <div class="h-4 w-1/2 rounded bg-neutral-100"></div>
                    <div class="h-24 rounded-xl bg-neutral-100"></div>
                    <div class="h-32 rounded-xl bg-neutral-100"></div>
                </div>
            </template>

            <template x-if="!loading && error">
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" x-text="error"></div>
            </template>

            <template x-if="!loading && archive">
                <div class="space-y-5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                :class="archive.visibility === 'public'
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : 'border-neutral-200 bg-neutral-100 text-neutral-600'"
                                class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                x-text="archive.visibility_label"
                            ></span>

                            <template x-if="archive.moderation_status === 'under_review'">
                                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                    Ditinjau Admin
                                </span>
                            </template>

                            <template x-if="archive.moderation_status === 'unpublished'">
                                <span class="inline-flex rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700">
                                    Unpublished
                                </span>
                            </template>
                        </div>

                        <h3 class="mt-2.5 text-base font-semibold text-neutral-900" x-text="archive.title"></h3>
                        <p class="mt-1 text-xs text-neutral-500" x-text="archive.original_filename"></p>
                    </div>

                    <template x-if="archive.is_owner && archive.moderation_status === 'under_review'">
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-800">
                            Arsip sedang ditinjau Admin; perubahan privasi, edit metadata, dan hapus sementara dikunci.
                        </div>
                    </template>

                    <template x-if="archive.moderation_status === 'unpublished' && archive.moderation_note">
                        <div class="rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-800">
                            <p class="font-semibold text-red-700">Catatan Moderasi Admin:</p>
                            <p class="mt-1" x-text="archive.moderation_note"></p>
                        </div>
                    </template>

                    <template x-if="archive.description">
                        <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-3.5">
                            <p class="text-[11px] font-medium text-neutral-500">Deskripsi</p>
                            <p class="mt-1 text-sm leading-relaxed text-neutral-700" x-text="archive.description"></p>
                        </div>
                    </template>

                    <dl class="divide-y divide-neutral-200 rounded-xl border border-neutral-200 text-xs">
                        <template x-if="!archive.is_owner">
                            <div class="flex justify-between gap-4 px-4 py-2.5">
                                <dt class="text-neutral-500">Pemilik</dt>
                                <dd class="text-right">
                                    <span class="block font-medium text-neutral-900" x-text="archive.owner_name"></span>
                                    <span class="block text-[11px] text-neutral-500" x-show="archive.owner_meta" x-text="archive.owner_meta"></span>
                                </dd>
                            </div>
                        </template>
                        <div class="flex justify-between gap-4 px-4 py-2.5">
                            <dt class="text-neutral-500">Kategori</dt>
                            <dd class="text-right font-medium text-neutral-900" x-text="archive.category_name"></dd>
                        </div>
                        <div class="flex justify-between gap-4 px-4 py-2.5">
                            <dt class="text-neutral-500">Mata Kuliah</dt>
                            <dd class="text-right font-medium text-neutral-900" x-text="archive.subject_name"></dd>
                        </div>
                        <div class="flex justify-between gap-4 px-4 py-2.5">
                            <dt class="text-neutral-500">Semester</dt>
                            <dd class="text-right font-medium text-neutral-900" x-text="archive.semester_name + ' · ' + archive.academic_year"></dd>
                        </div>
                        <div class="flex justify-between gap-4 px-4 py-2.5">
                            <dt class="text-neutral-500">Tipe &amp; Ukuran</dt>
                            <dd class="text-right font-medium text-neutral-900" x-text="archive.extension + ' · ' + archive.file_size_formatted"></dd>
                        </div>
                        <template x-if="archive.visibility === 'public'">
                            <div class="flex justify-between gap-4 px-4 py-2.5">
                                <dt class="text-neutral-500">Izin Unduh Publik</dt>
                                <dd class="text-right font-medium text-neutral-900" x-text="archive.allow_download ? 'Diizinkan' : 'Lihat detail saja'"></dd>
                            </div>
                        </template>
                        <div class="flex justify-between gap-4 px-4 py-2.5">
                            <dt class="text-neutral-500">Diunggah</dt>
                            <dd class="text-right text-neutral-700" x-text="archive.created_at_formatted"></dd>
                        </div>
                        <div class="flex justify-between gap-4 px-4 py-2.5">
                            <dt class="text-neutral-500">Total Unduhan</dt>
                            <dd class="text-right text-neutral-700" x-text="archive.download_count + ' kali'"></dd>
                        </div>
                    </dl>
                </div>
            </template>
        </div>

        {{-- Footer Actions --}}
        <template x-if="!loading && archive">
            <div class="space-y-2 border-t border-neutral-200 bg-neutral-50 px-4 py-4 sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <template x-if="archive.can_preview">
                        <button
                            type="button"
                            @click="$dispatch('open-archive-preview', {
                                title: archive.title,
                                filename: archive.original_filename,
                                extension: archive.extension,
                                size: archive.file_size_formatted,
                                previewType: archive.preview_type,
                                previewUrl: archive.preview_url,
                                downloadUrl: archive.can_download ? archive.download_url : ''
                            })"
                            class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-neutral-800"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                <circle cx="12" cy="12" r="3" />
                            </svg>
                            <span>Pratinjau</span>
                        </button>
                    </template>

                    <template x-if="archive.can_download">
                        <a
                            :href="archive.download_url"
                            :class="archive.can_preview
                                ? 'border border-neutral-200 bg-white text-neutral-700 hover:bg-neutral-100'
                                : 'bg-neutral-900 text-white hover:bg-neutral-800'"
                            class="flex-1 rounded-lg px-3.5 py-2 text-center text-xs font-medium transition"
                        >
                            Unduh File
                        </a>
                    </template>

                    <button
                        type="button"
                        @click="copyShareLink()"
                        class="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-100"
                    >
                        <span x-text="copied ? 'Tersalin!' : 'Salin Link'">Salin Link</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <a
                        :href="archive.show_url"
                        class="text-xs font-medium text-neutral-600 underline underline-offset-4 hover:text-neutral-900"
                    >
                        Buka Halaman Detail
                    </a>

                    <div class="flex items-center gap-3">
                        <template x-if="archive.can_update">
                            <a
                                :href="archive.edit_url"
                                class="text-xs font-medium text-neutral-700 hover:text-neutral-900"
                            >
                                Edit / Ganti File
                            </a>
                        </template>

                        <template x-if="archive.can_delete">
                            <button
                                type="button"
                                @click="$dispatch('open-confirm-modal', {
                                    title: 'Pindahkan Arsip ke Sampah?',
                                    message: 'Arsip ini akan dipindahkan ke Sampah dan masih bisa dipulihkan dalam 30 hari sebelum terhapus permanen.',
                                    itemLabel: archive.title,
                                    confirmText: 'Pindahkan ke Sampah',
                                    action: archive.destroy_url,
                                    method: 'DELETE'
                                })"
                                class="text-xs font-medium text-red-600 hover:text-red-700"
                            >
                                Hapus
                            </button>
                        </template>

                        <template x-if="archive.can_report && !archive.has_pending_report">
                            <button
                                type="button"
                                @click="open = false; $dispatch('open-report-modal', { url: archive.report_url, title: archive.title })"
                                class="text-xs font-medium text-red-600 hover:text-red-700"
                            >
                                Laporkan Arsip
                            </button>
                        </template>

                        <template x-if="archive.can_report && archive.has_pending_report">
                            <span class="text-xs text-amber-700">Sudah Dilaporkan</span>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
