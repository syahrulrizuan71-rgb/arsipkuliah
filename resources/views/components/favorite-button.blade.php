@props([
    'url',
    'favorited' => false,
    'reloadOnUnfavorite' => false,
    'compact' => true,
    'fullWidth' => false,
])

<div
    x-data="{
        favorited: @js((bool) $favorited),
        busy: false,
        async toggle() {
            if (this.busy) return;
            this.busy = true;
            try {
                const token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const res = await fetch(@js($url), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!res.ok) throw new Error('Gagal memperbarui favorit.');
                const data = await res.json();
                this.favorited = Boolean(data.favorited);
                this.$dispatch('notify', { message: data.message, type: 'success' });
                window.dispatchEvent(new CustomEvent('arsip-invalidate-cache'));
                if (@js((bool) $reloadOnUnfavorite) && !this.favorited) {
                    window.location.reload();
                }
            } catch (e) {
                this.$dispatch('notify', { message: e.message || 'Gagal memperbarui favorit.', type: 'error' });
            } finally {
                this.busy = false;
            }
        }
    }"
    {{ $attributes->class(['inline-flex', 'min-w-[calc(50%-0.25rem)] flex-1 sm:min-w-0 sm:flex-initial' => $fullWidth]) }}
>
    <button
        type="button"
        @click="toggle()"
        :disabled="busy"
        :title="favorited ? 'Hapus dari Favorit' : 'Tandai Favorit'"
        :aria-pressed="favorited.toString()"
        @class([
            'inline-flex items-center justify-center rounded-lg border transition disabled:opacity-50',
            'p-1.5' => $compact,
            'gap-1.5 px-3 py-2 text-xs font-medium' => ! $compact,
            'w-full sm:w-auto' => $fullWidth,
        ])
        :class="favorited
            ? 'border-amber-200 bg-amber-50 text-amber-600 hover:bg-amber-100'
            : 'border-neutral-200 bg-white text-neutral-500 hover:bg-neutral-50 hover:text-neutral-900'"
    >
        <svg
            class="h-4 w-4"
            viewBox="0 0 24 24"
            :fill="favorited ? 'currentColor' : 'none'"
            stroke="currentColor"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
        </svg>
        @if ($compact)
            <span class="sr-only" x-text="favorited ? 'Hapus dari Favorit' : 'Tandai Favorit'">Favorit</span>
        @else
            <span x-text="favorited ? 'Difavoritkan' : 'Favorit'">Favorit</span>
        @endif
    </button>
</div>
