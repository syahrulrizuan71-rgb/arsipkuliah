@props([
    'routeName',
    'categories',
    'filters',
    'allLabel' => 'Semua',
])

@php
    $sortValue = $filters['sort'] ?? 'latest';
    $studyProgramValue = trim((string) ($filters['study_program'] ?? ''));
    $baseParams = array_filter([
        'q' => $filters['q'] ?? null,
        'subject_id' => $filters['subject_id'] ?? null,
        'semester_id' => $filters['semester_id'] ?? null,
        'study_program' => $studyProgramValue !== '' ? $studyProgramValue : null,
        'sort' => $sortValue !== 'latest' ? $sortValue : null,
    ]);
    $activeCategoryId = $filters['category_id'] ?? null;
@endphp

<div class="flex min-w-0 flex-1 items-center justify-between gap-3">
    <div
        x-data="{
            canScrollLeft: false,
            canScrollRight: false,
            updateArrows() {
                const el = this.$refs.scroller;
                if (!el) return;
                this.canScrollLeft = el.scrollLeft > 4;
                this.canScrollRight = el.scrollLeft + el.clientWidth < el.scrollWidth - 4;
            },
            scrollTrack(delta) {
                this.$refs.scroller?.scrollBy({ left: delta, behavior: 'smooth' });
            },
            handleWheel(event) {
                const el = this.$refs.scroller;
                if (el && el.scrollWidth > el.clientWidth && Math.abs(event.deltaY) > 0) {
                    event.preventDefault();
                    el.scrollLeft += event.deltaY;
                }
            },
            init() {
                this.$nextTick(() => {
                    window.arsipCenterActiveTab?.(this.$refs.scroller, '[data-active-category]');
                    this.updateArrows();
                });
            }
        }"
        @resize.window.debounce.100ms="updateArrows()"
        class="relative flex min-w-0 flex-1 items-center gap-1"
    >
        {{-- Mobile Left Scroll Chevron --}}
        <button
            type="button"
            x-show="canScrollLeft"
            style="display: none;"
            @click="scrollTrack(-160)"
            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 shadow-2xs transition hover:bg-neutral-50 hover:text-neutral-900 md:hidden"
            aria-label="Geser kategori ke kiri"
        >
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6" />
            </svg>
        </button>

        {{-- Category Pills Track (Auto-centers active pill on mobile load) --}}
        <div
            x-ref="scroller"
            data-live-filter-tabs
            @arsip-tabs-updated="updateArrows()"
            @scroll.passive="updateArrows()"
            @wheel="handleWheel($event)"
            class="no-scrollbar flex min-w-0 flex-1 flex-nowrap items-center gap-1.5 overflow-x-auto py-0.5 md:flex-wrap md:overflow-visible md:py-0"
        >
            <a
                href="{{ route($routeName, $baseParams) }}"
                data-live-filter-link
                @if ($activeCategoryId === null) data-active-category="true" @endif
                @class([
                    'shrink-0 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-medium transition',
                    'bg-neutral-900 text-white' => $activeCategoryId === null,
                    'border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' => $activeCategoryId !== null,
                ])
            >
                {{ $allLabel }}
            </a>

            @foreach ($categories as $category)
                @php
                    $isActive = $activeCategoryId === $category->id;
                @endphp
                <a
                    href="{{ route($routeName, array_merge($baseParams, ['category_id' => $category->id])) }}"
                    data-live-filter-link
                    @if ($isActive) data-active-category="true" @endif
                    @class([
                        'shrink-0 whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-medium transition',
                        'bg-neutral-900 text-white' => $isActive,
                        'border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-50 hover:text-neutral-900' => ! $isActive,
                    ])
                >
                    {{ $category->name }}
                </a>
            @endforeach
        </div>

        {{-- Mobile Right Scroll Chevron --}}
        <button
            type="button"
            x-show="canScrollRight"
            style="display: none;"
            @click="scrollTrack(160)"
            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 shadow-2xs transition hover:bg-neutral-50 hover:text-neutral-900 md:hidden"
            aria-label="Geser kategori ke kanan"
        >
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m9 18 6-6-6-6" />
            </svg>
        </button>
    </div>

    @if ($slot->isNotEmpty())
        <div class="hidden shrink-0 md:block">
            {{ $slot }}
        </div>
    @endif
</div>
