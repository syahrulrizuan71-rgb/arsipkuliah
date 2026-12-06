<div
    x-data="window.arsipCreatePwaInstallBanner()"
    x-show="visible"
    x-cloak
    x-transition.opacity.duration.200ms
    role="region"
    aria-label="Pasang aplikasi ARSIPKULIAH"
    {{ $attributes->merge(['class' => 'rounded-xl border border-neutral-200 bg-white p-3.5 shadow-xs sm:p-4']) }}
>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-neutral-200 bg-neutral-50 p-1 shadow-xs">
                <img
                    src="{{ asset('images/pwa/icon-192.png') }}"
                    alt="Ikon ARSIPKULIAH"
                    class="h-full w-full rounded-lg object-contain"
                    width="32"
                    height="32"
                >
            </span>

            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-neutral-900">
                    Pasang Aplikasi ARSIPKULIAH
                </p>
                <p x-show="mode === 'prompt'" class="mt-0.5 text-xs leading-relaxed text-neutral-500">
                    Akses lebih cepat dari layar utama ponsel tanpa mengetik alamat web.
                </p>
                <p x-show="mode === 'ios'" class="mt-0.5 text-xs leading-relaxed text-neutral-500">
                    Di Safari, ketuk ikon <span class="font-semibold text-neutral-800">Bagikan</span> lalu pilih <span class="font-semibold text-neutral-800">Tambahkan ke Layar Utama</span>.
                </p>
            </div>
        </div>

        <div class="grid shrink-0 grid-cols-2 gap-2 sm:flex sm:items-center">
            <button
                type="button"
                @click="dismiss()"
                :class="mode === 'ios' ? 'col-span-2 sm:col-span-1' : ''"
                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 sm:min-h-9"
            >
                <span x-text="mode === 'ios' ? 'Mengerti' : 'Nanti'"></span>
            </button>

            <button
                x-show="mode === 'prompt'"
                type="button"
                @click="install()"
                :disabled="installing"
                class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-medium text-white shadow-xs transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-60 sm:min-h-9"
            >
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                    <polyline points="7 10 12 15 17 10" />
                    <line x1="12" x2="12" y1="15" y2="3" />
                </svg>
                <span x-text="installing ? 'Memasang...' : 'Pasang App'"></span>
            </button>
        </div>
    </div>
</div>
