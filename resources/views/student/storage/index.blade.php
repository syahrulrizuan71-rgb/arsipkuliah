@extends('layouts.student')

@section('title', 'Detail Storage — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Dashboard / Detail Storage')

@section('banner_actions')
    <a
        href="{{ route('student.trash.index') }}"
        class="rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-xs font-medium text-neutral-700 shadow-xs transition hover:bg-neutral-50"
    >
        Kelola Sampah
    </a>
@endsection

@section('content')
    @php
        $statusBadge = match ($summary['status_level'] ?? 'normal') {
            'danger' => ['label' => 'Hampir Penuh', 'class' => 'border-red-200 bg-red-50 text-red-700'],
            'warning' => ['label' => 'Mendekati Batas', 'class' => 'border-amber-200 bg-amber-50 text-amber-700'],
            default => ['label' => 'Normal', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-700'],
        };
    @endphp

    <div class="space-y-6">

        {{-- Storage Capacity Summary Card --}}
        <section class="rounded-xl border border-neutral-200 bg-white p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-medium text-neutral-500">Pemakaian Kuota Penyimpanan</p>
                    <p class="mt-1 text-2xl font-semibold tracking-tight text-neutral-900">
                        {{ $summary['used_formatted'] }}
                        <span class="text-sm font-normal text-neutral-500">dari {{ $summary['quota_formatted'] }}</span>
                    </p>
                </div>

                <span class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium {{ $statusBadge['class'] }}">
                    <span>{{ $summary['percentage'] }}%</span>
                    <span>·</span>
                    <span>{{ $statusBadge['label'] }}</span>
                </span>
            </div>

            <div class="mt-4 h-2.5 w-full overflow-hidden rounded-full bg-neutral-100">
                <div
                    class="h-full rounded-full transition-all {{ $summary['bar_color'] }}"
                    @style(['width: '.$summary['percentage'].'%'])
                ></div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-4 border-t border-neutral-200 pt-5 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-neutral-500">Terpakai (Aktif + Sampah)</p>
                    <p class="mt-1 text-sm font-semibold text-neutral-900">{{ $summary['used_formatted'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500">Sisa Kuota Tersedia</p>
                    <p class="mt-1 text-sm font-semibold text-neutral-900">{{ $summary['remaining_formatted'] }}</p>
                </div>
                <div>
                    <p class="text-xs text-neutral-500">Total Kapasitas Akun</p>
                    <p class="mt-1 text-sm font-semibold text-neutral-900">{{ $summary['quota_formatted'] }}</p>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Breakdown per Category + Trash --}}
            <section class="rounded-xl border border-neutral-200 bg-white p-6">
                <h2 class="text-sm font-semibold text-neutral-800">Rincian Pemakaian per Kategori</h2>
                <p class="mt-1 text-xs text-neutral-500">
                    Proporsi pemakaian dihitung terhadap total kuota penyimpanan Anda.
                </p>

                <div class="mt-5 space-y-4">
                    @foreach ($categories as $category)
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <a
                                    href="{{ route('student.archives.index', ['category_id' => $category['id']]) }}"
                                    class="font-medium text-neutral-800 hover:text-neutral-900 hover:underline"
                                >
                                    {{ $category['name'] }}
                                    <span class="font-normal text-neutral-500">({{ $category['files_count'] }} file)</span>
                                </a>
                                <span class="shrink-0 text-neutral-600">
                                    {{ $category['formatted'] }} · {{ $category['percentage'] }}%
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-100">
                                <div
                                    class="h-full rounded-full bg-neutral-900"
                                    @style(['width: '.$category['percentage'].'%'])
                                ></div>
                            </div>
                        </div>
                    @endforeach

                    {{-- Trash Row --}}
                    <div class="space-y-1.5 border-t border-neutral-200 pt-4">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <a
                                href="{{ route('student.trash.index') }}"
                                class="font-medium text-amber-700 hover:underline"
                            >
                                Sampah (Trash)
                                <span class="font-normal text-amber-600">({{ $trash['files_count'] }} file)</span>
                            </a>
                            <span class="shrink-0 text-neutral-600">
                                {{ $trash['formatted'] }} · {{ $trash['percentage'] }}%
                            </span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-neutral-100">
                            <div
                                class="h-full rounded-full bg-amber-500"
                                @style(['width: '.$trash['percentage'].'%'])
                            ></div>
                        </div>
                        <p class="text-[11px] text-neutral-500">
                            Hapus permanen file di Sampah untuk langsung mengembalikan ruang kuota. Retensi otomatis {{ $retention_days }} hari.
                        </p>
                    </div>
                </div>
            </section>

            {{-- Top 5 Largest Active Files --}}
            <section class="rounded-xl border border-neutral-200 bg-white p-6">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-neutral-800">5 File Terbesar</h2>
                        <p class="mt-1 text-xs text-neutral-500">
                            Arsip aktif dengan ukuran penyimpanan terbesar di akun Anda.
                        </p>
                    </div>
                </div>

                @if ($largest_archives->isEmpty())
                    <div class="mt-6 rounded-xl border border-dashed border-neutral-200 bg-neutral-50 p-8 text-center">
                        <p class="text-sm font-medium text-neutral-700">Belum ada arsip aktif</p>
                        <p class="mt-1 text-xs text-neutral-500">
                            File yang Anda unggah akan muncul di sini berdasarkan ukuran terbesar.
                        </p>
                        <a
                            href="{{ route('student.archives.index') }}"
                            class="mt-4 inline-flex items-center rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                        >
                            Buka Arsip Saya
                        </a>
                    </div>
                @else
                    <ul class="mt-5 divide-y divide-neutral-200">
                        @foreach ($largest_archives as $archive)
                            <li class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <a
                                    href="{{ route('student.archives.show', $archive) }}"
                                    class="flex min-w-0 flex-1 items-center gap-3"
                                >
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-neutral-50">
                                        <x-file-icon :extension="$archive->extension" size="h-4 w-4" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-medium text-neutral-900 hover:underline">
                                            {{ $archive->title }}
                                        </p>
                                        <p class="truncate text-xs text-neutral-500">
                                            {{ $archive->category?->name ?? '-' }} · {{ $archive->subject?->name ?? $archive->custom_subject_name ?? '-' }}
                                        </p>
                                    </div>
                                </a>

                                <span class="shrink-0 text-xs font-semibold text-neutral-700">
                                    {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
