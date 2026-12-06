@props(['slug' => '', 'icon' => ''])

@php
    $key = strtolower((string) $slug);
    $iconKey = strtolower((string) $icon);

    $variant = match (true) {
        $key === 'tugas-kuliah' || str_contains($key, 'tugas') => 'blue',
        $key === 'makalah' || str_contains($key, 'makalah') || str_contains($key, 'jurnal') || str_contains($key, 'skripsi') => 'rose',
        $key === 'laporan-praktikum' || str_contains($key, 'praktikum') || str_contains($key, 'laporan') => 'emerald',
        $key === 'presentasi' || str_contains($key, 'presentasi') || str_contains($key, 'slide') => 'orange',
        $key === 'project-source-code' || str_contains($key, 'project') || str_contains($key, 'code') => 'violet',
        str_contains($key, 'excel') || str_contains($key, 'spreadsheet') || str_contains($key, 'data') => 'teal',
        $key === 'lainnya' => 'slate',
        default => match ($iconKey) {
            'book', 'book-open' => 'rose',
            'code', 'terminal' => 'violet',
            'flask', 'beaker' => 'emerald',
            'presentation', 'monitor' => 'orange',
            default => 'indigo',
        },
    };

    $palette = match ($variant) {
        'blue' => ['back' => '#BFDBFE', 'front' => '#EFF6FF', 'stroke' => '#93C5FD', 'glyph' => '#2563EB'],
        'rose' => ['back' => '#FECDD3', 'front' => '#FFF1F2', 'stroke' => '#FDA4AF', 'glyph' => '#E11D48'],
        'emerald' => ['back' => '#A7F3D0', 'front' => '#ECFDF5', 'stroke' => '#6EE7B7', 'glyph' => '#059669'],
        'orange' => ['back' => '#FED7AA', 'front' => '#FFF7ED', 'stroke' => '#FDBA74', 'glyph' => '#EA580C'],
        'violet' => ['back' => '#DDD6FE', 'front' => '#F5F3FF', 'stroke' => '#C4B5FD', 'glyph' => '#7C3AED'],
        'teal' => ['back' => '#99F6E4', 'front' => '#F0FDFA', 'stroke' => '#5EEAD4', 'glyph' => '#0D9488'],
        'indigo' => ['back' => '#C7D2FE', 'front' => '#EEF2FF', 'stroke' => '#A5B4FC', 'glyph' => '#4F46E5'],
        default => ['back' => '#CBD5E1', 'front' => '#F8FAFC', 'stroke' => '#CBD5E1', 'glyph' => '#475569'],
    };
@endphp

<svg
    {{ $attributes->merge(['class' => 'h-11 w-13 shrink-0 transition-transform duration-200 group-hover:scale-105']) }}
    viewBox="0 0 56 46"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
>
    {{-- Back Folder Tab --}}
    <path
        d="M2 8C2 4.68629 4.68629 2 8 2H19.1716C20.7629 2 22.289 2.63214 23.4142 3.75736L26.2426 6.58579C26.9928 7.33593 28.0102 7.75736 29.0711 7.75736H48C51.3137 7.75736 54 10.4436 54 13.7574V38C54 41.3137 51.3137 44 48 44H8C4.68629 44 2 41.3137 2 38V8Z"
        fill="{{ $palette['back'] }}"
    />

    {{-- Front Pocket --}}
    <rect
        x="2"
        y="12"
        width="52"
        height="32"
        rx="6"
        fill="{{ $palette['front'] }}"
        stroke="{{ $palette['stroke'] }}"
        stroke-width="1.25"
    />

    {{-- Contextual Center Emblem --}}
    @if ($variant === 'blue')
        {{-- Tugas Kuliah: Clipboard / Checklist --}}
        <path
            d="M23.5 28L26.5 31L33 24.5"
            stroke="{{ $palette['glyph'] }}"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    @elseif ($variant === 'rose')
        {{-- Makalah: Document Lines --}}
        <path
            d="M22 24.5H34M22 28.5H34M22 32.5H29"
            stroke="{{ $palette['glyph'] }}"
            stroke-width="1.85"
            stroke-linecap="round"
        />
    @elseif ($variant === 'emerald')
        {{-- Laporan Praktikum: Lab Flask --}}
        <path
            d="M25.5 21.5H30.5M26.8 21.5V26L23.2 32.2C22.7 33 23.3 34 24.2 34H31.8C32.7 34 33.3 33 32.8 32.2L29.2 26V21.5"
            stroke="{{ $palette['glyph'] }}"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    @elseif ($variant === 'orange')
        {{-- Presentasi: Play / Slide Screen --}}
        <path
            d="M25 23.5L32.5 28L25 32.5V23.5Z"
            fill="{{ $palette['glyph'] }}"
        />
    @elseif ($variant === 'violet')
        {{-- Project / Source Code: </> Brackets --}}
        <path
            d="M24 25L20.5 28.2L24 31.4M32 25L35.5 28.2L32 31.4M29.2 23.5L26.8 33"
            stroke="{{ $palette['glyph'] }}"
            stroke-width="1.85"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    @elseif ($variant === 'teal')
        {{-- Spreadsheet / Data Grid --}}
        <rect x="22" y="23" width="12" height="10" rx="1.5" stroke="{{ $palette['glyph'] }}" stroke-width="1.7" />
        <path d="M22 26.5H34M27.5 23V33" stroke="{{ $palette['glyph'] }}" stroke-width="1.5" />
    @else
        {{-- Lainnya / General: Stacked Layers --}}
        <path
            d="M21.5 26.5L28 23L34.5 26.5L28 30L21.5 26.5ZM21.5 30.5L28 34L34.5 30.5"
            stroke="{{ $palette['glyph'] }}"
            stroke-width="1.75"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
    @endif
</svg>
