@props(['extension' => '', 'size' => 'h-5 w-5'])

@php
    $ext = strtolower((string) $extension);

    // Preserve extra utility classes (e.g. mt-0.5) while scaling icon cleanly for crisp badge legibility
    $extraClasses = trim((string) preg_replace('/\b[hw]-\d+(?:\.\d+)?\b/', '', (string) $size));

    $resolvedSize = match (true) {
        str_contains((string) $size, 'h-6') => 'h-8 w-8',
        str_contains((string) $size, 'h-4') => 'h-6 w-6',
        default => 'h-7 w-7',
    };

    $svgClass = trim("{$resolvedSize} shrink-0 {$extraClasses}");
@endphp

@if (in_array($ext, ['doc', 'docx'], true))
    {{-- Microsoft Word style icon --}}
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect x="9" y="3" width="20" height="26" rx="3" fill="#EFF6FF" stroke="#BFDBFE" stroke-width="1.25" />
        <path d="M19.5 9.5H25.5M19.5 14H25.5M19.5 18.5H25.5M15 23H25.5" stroke="#60A5FA" stroke-width="1.6" stroke-linecap="round" />
        <rect x="2" y="7.5" width="16" height="17" rx="3.2" fill="#185ABD" />
        <path d="M5.4 12.2L7.15 19.6H8.45L10 14.3L11.55 19.6H12.85L14.6 12.2" stroke="#FFFFFF" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
@elseif (in_array($ext, ['xls', 'xlsx'], true))
    {{-- Microsoft Excel style icon --}}
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect x="9" y="3" width="20" height="26" rx="3" fill="#ECFDF5" stroke="#A7F3D0" stroke-width="1.25" />
        <rect x="19" y="7.5" width="6.5" height="3.5" rx="0.8" fill="#6EE7B7" />
        <rect x="19" y="13" width="6.5" height="3.5" rx="0.8" fill="#34D399" />
        <rect x="19" y="18.5" width="6.5" height="3.5" rx="0.8" fill="#10B981" />
        <rect x="12.5" y="23.5" width="13" height="2" rx="0.8" fill="#A7F3D0" />
        <rect x="2" y="7.5" width="16" height="17" rx="3.2" fill="#107C41" />
        <path d="M6.7 12.4L13.3 19.6M13.3 12.4L6.7 19.6" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" />
    </svg>
@elseif (in_array($ext, ['ppt', 'pptx'], true))
    {{-- Microsoft PowerPoint style icon --}}
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect x="9" y="3" width="20" height="26" rx="3" fill="#FFF7ED" stroke="#FED7AA" stroke-width="1.25" />
        <circle cx="21.5" cy="12" r="4.2" fill="#FDBA74" />
        <path d="M21.5 12V7.8A4.2 4.2 0 0 1 25.7 12H21.5Z" fill="#EA580C" />
        <path d="M16 20H25.5M14 23.5H23" stroke="#FB923C" stroke-width="1.6" stroke-linecap="round" />
        <rect x="2" y="7.5" width="16" height="17" rx="3.2" fill="#C43E1C" />
        <path d="M7.5 19.8V12.2H10.7C12.25 12.2 13.3 13.1 13.3 14.55C13.3 16 12.25 16.9 10.7 16.9H7.5" stroke="#FFFFFF" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
@elseif ($ext === 'pdf')
    {{-- PDF document badge icon --}}
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M7 3H20.5L27 9.5V27C27 28.1046 26.1046 29 25 29H7C5.89543 29 5 28.1046 5 27V5C5 3.89543 5.89543 3 7 3Z" fill="#FEF2F2" stroke="#FECACA" stroke-width="1.25" />
        <path d="M20.5 3V8C20.5 8.82843 21.1716 9.5 22 9.5H27L20.5 3Z" fill="#FCA5A5" />
        <rect x="2" y="14.5" width="23.5" height="10.5" rx="2.5" fill="#DC2626" />
        <text x="13.75" y="22.1" text-anchor="middle" fill="#FFFFFF" font-family="Inter, Arial, sans-serif" font-size="7.2" font-weight="700" letter-spacing="0.4">PDF</text>
    </svg>
@elseif (in_array($ext, ['zip', 'rar'], true))
    {{-- Archive ZIP / RAR icon --}}
    @php
        $isRar = $ext === 'rar';
        $bgFill = $isRar ? '#FFFBEB' : '#F5F3FF';
        $bgStroke = $isRar ? '#FDE68A' : '#DDD6FE';
        $zipFill = $isRar ? '#F59E0B' : '#8B5CF6';
        $badgeFill = $isRar ? '#D97706' : '#7C3AED';
        $label = $isRar ? 'RAR' : 'ZIP';
    @endphp
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect x="5" y="3" width="22" height="26" rx="3.2" fill="{{ $bgFill }}" stroke="{{ $bgStroke }}" stroke-width="1.25" />
        <rect x="14.2" y="5.5" width="2.2" height="2" rx="0.5" fill="{{ $zipFill }}" />
        <rect x="16.4" y="8" width="2.2" height="2" rx="0.5" fill="{{ $zipFill }}" />
        <rect x="14.2" y="10.5" width="2.2" height="2" rx="0.5" fill="{{ $zipFill }}" />
        <rect x="2" y="14.5" width="23.5" height="10.5" rx="2.5" fill="{{ $badgeFill }}" />
        <text x="13.75" y="22.1" text-anchor="middle" fill="#FFFFFF" font-family="Inter, Arial, sans-serif" font-size="7.2" font-weight="700" letter-spacing="0.5">{{ $label }}</text>
    </svg>
@elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true))
    {{-- Image file icon --}}
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect x="3" y="4.5" width="26" height="23" rx="4" fill="#F0FDFA" stroke="#99F6E4" stroke-width="1.25" />
        <circle cx="10.5" cy="11.5" r="2.6" fill="#F59E0B" />
        <path d="M5.5 24.5L12.2 17.5C12.8 16.9 13.8 16.9 14.4 17.5L18 21.2L21.1 18C21.7 17.4 22.7 17.4 23.3 18L26.5 21.5V24.5C26.5 25.3 25.8 26 25 26H7C6.2 26 5.5 25.3 5.5 24.5Z" fill="#0D9488" />
    </svg>
@elseif ($ext === 'txt')
    {{-- Plain Text document icon --}}
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M7 3H20.5L27 9.5V27C27 28.1046 26.1046 29 25 29H7C5.89543 29 5 28.1046 5 27V5C5 3.89543 5.89543 3 7 3Z" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="1.25" />
        <path d="M20.5 3V8C20.5 8.82843 21.1716 9.5 22 9.5H27L20.5 3Z" fill="#CBD5E1" />
        <path d="M9.5 11H17.5" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" />
        <rect x="2" y="14.5" width="23.5" height="10.5" rx="2.5" fill="#475569" />
        <text x="13.75" y="22.1" text-anchor="middle" fill="#FFFFFF" font-family="Inter, Arial, sans-serif" font-size="7.2" font-weight="700" letter-spacing="0.4">TXT</text>
    </svg>
@else
    {{-- Generic file icon --}}
    <svg {{ $attributes->merge(['class' => $svgClass]) }} viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M7 3H20.5L27 9.5V27C27 28.1046 26.1046 29 25 29H7C5.89543 29 5 28.1046 5 27V5C5 3.89543 5.89543 3 7 3Z" fill="#F5F5F5" stroke="#D4D4D4" stroke-width="1.25" />
        <path d="M20.5 3V8C20.5 8.82843 21.1716 9.5 22 9.5H27L20.5 3Z" fill="#D4D4D4" />
        <path d="M10 15.5H22M10 19.5H22M10 23.5H17" stroke="#737373" stroke-width="1.6" stroke-linecap="round" />
    </svg>
@endif
