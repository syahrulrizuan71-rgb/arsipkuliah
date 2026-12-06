@php
    $initialType = session('success') ? 'success' : (session('error') ? 'error' : 'success');
    $initialMessage = session('success') ?? session('error') ?? '';
@endphp

<div
    x-data="{
        show: @js($initialMessage !== ''),
        type: @js($initialType),
        message: @js($initialMessage),
        progressKey: 0,
        timer: null,
        init() {
            if (this.show) {
                this.progressKey++;
                this.scheduleHide();
            }
        },
        notify(detail) {
            this.message = detail?.message || '';
            this.type = detail?.type || 'success';
            if (!this.message) return;
            this.show = true;
            this.progressKey++;
            this.scheduleHide();
        },
        scheduleHide() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.show = false; }, 3800);
        }
    }"
    @notify.window="notify($event.detail)"
    x-show="show"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2 sm:-translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100 translate-y-0"
    x-transition:leave-end="opacity-0 translate-y-2 sm:-translate-y-2"
    style="display: none;"
    role="status"
    aria-live="polite"
    class="pwa-toast-safe fixed right-4 bottom-4 left-4 z-70 sm:top-4 sm:right-4 sm:bottom-auto sm:left-auto sm:w-full sm:max-w-sm"
>
    <div
        :class="type === 'error' ? 'border-red-200' : (type === 'info' ? 'border-indigo-200' : 'border-emerald-200')"
        class="relative flex items-center gap-3 overflow-hidden rounded-xl border bg-white px-3.5 py-3 shadow-lg sm:px-4 sm:py-3.5"
    >
        <template x-if="type !== 'error' && type !== 'info'">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 6 9 17l-5-5" />
                </svg>
            </span>
        </template>

        <template x-if="type === 'info'">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" />
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" />
                </svg>
            </span>
        </template>

        <template x-if="type === 'error'">
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10" />
                    <path d="M12 8v4" />
                    <path d="M12 16h.01" />
                </svg>
            </span>
        </template>

        <p class="min-w-0 flex-1 wrap-break-word text-xs leading-snug font-medium text-neutral-800 sm:text-sm" x-text="message"></p>

        <button
            type="button"
            @click="show = false"
            class="-mr-1 shrink-0 rounded-lg p-1.5 text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-600"
            aria-label="Tutup notifikasi"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6 6 18" />
                <path d="m6 6 12 12" />
            </svg>
        </button>

        {{-- 3.8s auto-dismiss countdown progress line --}}
        <template x-if="show">
            <span
                :key="progressKey"
                :class="type === 'error' ? 'bg-red-500' : (type === 'info' ? 'bg-indigo-500' : 'bg-emerald-500')"
                class="toast-progress-bar absolute right-0 bottom-0 left-0 h-0.5 opacity-80"
                aria-hidden="true"
            ></span>
        </template>
    </div>
</div>
