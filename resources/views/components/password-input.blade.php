@props([
    'id',
    'name',
    'autocomplete' => 'current-password',
    'placeholder' => '',
    'required' => true,
    'size' => 'md',
    'withIcon' => false,
])

@php
    $paddingClass = $size === 'sm' ? 'py-2' : 'py-2.5';
    $leftPaddingClass = $withIcon ? 'pl-10' : 'pl-3.5';
@endphp

<div x-data="{ show: false }" class="relative mt-1.5">
    @if ($withIcon)
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-neutral-400" aria-hidden="true">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
            </svg>
        </span>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="password"
        :type="show ? 'text' : 'password'"
        @if ($required) required @endif
        autocomplete="{{ $autocomplete }}"
        @if ($placeholder !== '') placeholder="{{ $placeholder }}" @endif
        {{ $attributes->merge([
            'class' => "block w-full rounded-lg border border-neutral-200 bg-white {$leftPaddingClass} pr-10 {$paddingClass} text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none",
        ]) }}
    >

    <button
        type="button"
        @click="show = !show"
        :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'"
        :aria-pressed="show.toString()"
        class="absolute inset-y-0 right-0 flex items-center px-3 text-neutral-400 transition hover:text-neutral-700 focus:text-neutral-900 focus:outline-none"
    >
        {{-- Eye (show password) --}}
        <svg
            x-show="!show"
            class="h-4 w-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
            <circle cx="12" cy="12" r="3" />
        </svg>

        {{-- Eye-off (hide password) --}}
        <svg
            x-show="show"
            style="display: none;"
            class="h-4 w-4"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
            <path d="m2 2 20 20" />
        </svg>
    </button>
</div>
