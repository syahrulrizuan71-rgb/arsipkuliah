@props([
    'items' => [],
])

<div
    x-data="{
        init() {
            this.$nextTick(() => {
                window.arsipCenterActiveTab?.(this.$refs.track, '[data-active-tab]');
            });
        }
    }"
    class="no-scrollbar flex w-full flex-nowrap items-center gap-1 overflow-x-auto rounded-lg border border-neutral-200 bg-white p-1 sm:inline-flex sm:w-auto"
    x-ref="track"
>
    @foreach ($items as $item)
        @php
            $isActive = (bool) ($item['active'] ?? false);
        @endphp
        <a
            href="{{ $item['url'] }}"
            @if ($isActive) data-active-tab="true" @endif
            @class([
                'inline-flex flex-1 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-md px-3 py-1.5 text-xs font-medium transition sm:flex-initial',
                'bg-neutral-900 text-white' => $isActive,
                'text-neutral-600 hover:text-neutral-900' => ! $isActive,
            ])
        >
            <span>{{ $item['label'] }}</span>
            @if (array_key_exists('count', $item) && $item['count'] !== null)
                <span
                    @class([
                        'rounded-full px-1.5 py-0.5 text-[11px] tabular-nums',
                        'bg-white/20 text-white' => $isActive,
                        'bg-neutral-100 text-neutral-600' => ! $isActive,
                    ])
                >
                    {{ $item['count'] }}
                </span>
            @endif
        </a>
    @endforeach
</div>
