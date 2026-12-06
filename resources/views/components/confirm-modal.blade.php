<div
    x-data="{
        open: false,
        title: 'Konfirmasi Hapus',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        itemLabel: '',
        confirmText: 'Ya, Lanjutkan',
        action: '',
        method: 'DELETE',
        openConfirm(detail) {
            this.title = detail.title || 'Konfirmasi Hapus';
            this.message = detail.message || 'Arsip akan dipindahkan ke Sampah dan masih dapat dipulihkan sebelum masa retensi berakhir.';
            this.itemLabel = detail.itemLabel || '';
            this.confirmText = detail.confirmText || 'Pindahkan ke Sampah';
            this.action = detail.action || '';
            this.method = (detail.method || 'DELETE').toUpperCase();
            this.open = true;
        },
        close() {
            this.open = false;
        }
    }"
    @open-confirm-modal.window="openConfirm($event.detail)"
    @keydown.escape.window="if (open) close()"
    x-show="open"
    x-transition.opacity.duration.150ms
    style="display: none;"
    class="!mt-0 fixed inset-0 z-70 flex items-center justify-center bg-neutral-900/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="confirm-modal-title"
>
    <div
        @click.outside="close()"
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl"
    >
        <div class="flex items-start gap-3.5">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 6h18" />
                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                    <line x1="10" x2="10" y1="11" y2="17" />
                    <line x1="14" x2="14" y1="11" y2="17" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <h3 id="confirm-modal-title" class="text-base font-semibold text-neutral-900" x-text="title"></h3>
                <p class="mt-1.5 text-xs leading-relaxed text-neutral-500" x-text="message"></p>
            </div>
        </div>

        <template x-if="itemLabel">
            <div class="mt-4 rounded-xl border border-neutral-200 bg-neutral-50 px-3.5 py-2.5">
                <p class="truncate text-xs font-medium text-neutral-800" x-text="itemLabel"></p>
            </div>
        </template>

        <form method="POST" :action="action" class="mt-6 flex items-center justify-end gap-2.5">
            @csrf
            <template x-if="method !== 'POST'">
                <input type="hidden" name="_method" :value="method">
            </template>

            <button
                type="button"
                @click="close()"
                class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
            >
                Batal
            </button>

            <button
                type="submit"
                class="rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white shadow-xs transition hover:bg-red-700"
                x-text="confirmText"
            ></button>
        </form>
    </div>
</div>
