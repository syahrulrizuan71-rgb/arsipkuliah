@props(['size' => 'md'])

@php
    $sizeClass = $size === 'sm' ? 'h-8 w-8' : 'h-9 w-9';
@endphp

<button
    type="button"
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            localStorage.setItem('arsipkuliah_theme', this.dark ? 'dark' : 'light');
            window.dispatchEvent(new CustomEvent('arsipkuliah-theme-changed', { detail: { dark: this.dark } }));
        }
    }"
    @click="toggle()"
    :aria-label="dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
    :title="dark ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Gelap'"
    class="inline-flex {{ $sizeClass }} shrink-0 items-center justify-center rounded-lg border border-neutral-200 bg-white text-neutral-600 transition hover:bg-neutral-100 hover:text-neutral-900"
>
    {{-- Moon icon (shown when light mode is active) --}}
    <svg
        x-show="!dark"
        class="h-4 w-4"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.75"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
    </svg>

    {{-- Sun icon (shown when dark mode is active) --}}
    <svg
        x-show="dark"
        style="display: none;"
        class="h-4 w-4 text-amber-400"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.75"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2" />
        <path d="M12 20v2" />
        <path d="m4.93 4.93 1.41 1.41" />
        <path d="m17.66 17.66 1.41 1.41" />
        <path d="M2 12h2" />
        <path d="M20 12h2" />
        <path d="m6.34 17.66-1.41 1.41" />
        <path d="m19.07 4.93-1.41 1.41" />
    </svg>
</button>
