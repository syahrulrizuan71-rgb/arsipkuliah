@extends('layouts.student')

@section('title', 'Sampah — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Dashboard / Sampah')

@if ($deletableCount > 0)
    @section('banner_actions')
        <button
            type="button"
            @click="$dispatch('open-empty-trash-modal')"
            class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-3.5 py-2 text-xs font-medium text-red-700 shadow-xs transition hover:bg-red-50"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 6h18" />
                <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
            </svg>
            <span>Kosongkan Sampah</span>
        </button>
    @endsection
@endif

@section('content')
    <div
        x-data="{
            deleteModalOpen: false,
            emptyModalOpen: false,
            targetUrl: '',
            targetTitle: '',
            targetSize: '',
            openDeleteModal(url, title, size) {
                this.targetUrl = url;
                this.targetTitle = title;
                this.targetSize = size;
                this.deleteModalOpen = true;
            }
        }"
        @open-empty-trash-modal.window="emptyModalOpen = true"
        @keydown.escape.window="deleteModalOpen = false; emptyModalOpen = false"
        class="space-y-6"
    >

        {{-- Retention Notice Banner --}}
        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-xs text-amber-800">
            <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 16v-4" />
                <path d="M12 8h.01" />
            </svg>
            <p class="leading-relaxed">
                Arsip di Sampah <strong>tetap dihitung ke kuota penyimpanan</strong> dan akan dihapus permanen otomatis setelah <strong>{{ $retentionDays }} hari</strong>.
            </p>
        </div>

        {{-- Trashed Archives List --}}
        <section class="rounded-xl border border-neutral-200 bg-white">
            @if ($archives->isEmpty())
                <div class="p-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-neutral-100 text-neutral-500">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18" />
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                        </svg>
                    </div>
                    <h2 class="mt-3 text-sm font-semibold text-neutral-900">Sampah kosong</h2>
                    <p class="mt-1 text-xs text-neutral-500">
                        Tidak ada arsip yang berada di Sampah saat ini.
                    </p>
                    <div class="mt-4">
                        <a
                            href="{{ route('student.archives.index') }}"
                            class="inline-flex items-center rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                        >
                            Kembali ke Arsip Saya
                        </a>
                    </div>
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-neutral-200 bg-neutral-50 text-xs font-medium text-neutral-500">
                            <tr>
                                <th class="px-6 py-3">Judul Arsip</th>
                                <th class="px-4 py-3">Mata Kuliah &amp; Kategori</th>
                                <th class="px-4 py-3">Ukuran &amp; Sisa Retensi</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @foreach ($archives as $archive)
                                @php
                                    $expiresAt = $archive->deleted_at->copy()->addDays($retentionDays);
                                    $remainingDays = max(0, (int) ceil(now()->diffInSeconds($expiresAt, false) / 86400));
                                    $formattedSize = \App\Support\ByteFormatter::format($archive->file_size_bytes);
                                    $isLocked = $archive->moderation_status === \App\Enums\ModerationStatus::UnderReview;
                                @endphp
                                <tr class="transition hover:bg-neutral-50/70">
                                    <td class="max-w-xs px-6 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <x-file-icon :extension="$archive->extension" size="h-5 w-5" />
                                            <div class="min-w-0">
                                                <p class="truncate font-medium text-neutral-900">{{ $archive->title }}</p>
                                                <p class="truncate text-xs text-neutral-500">
                                                    {{ $archive->original_filename }} · Dihapus {{ $archive->deleted_at?->format('d M Y') }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="text-sm text-neutral-800">
                                            {{ $archive->subject?->name ?? $archive->custom_subject_name ?? '-' }}
                                        </p>
                                        <p class="text-xs text-neutral-500">
                                            {{ $archive->category?->name ?? '-' }} · {{ $archive->semester?->name ?? '-' }}
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <p class="text-sm text-neutral-700">{{ $formattedSize }}</p>
                                        <p @class([
                                            'text-xs font-medium',
                                            'text-red-600' => $remainingDays <= 3,
                                            'text-neutral-500' => $remainingDays > 3,
                                        ])>
                                            @if ($remainingDays > 0)
                                                Tersisa {{ $remainingDays }} hari
                                            @else
                                                Segera dihapus otomatis
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-6 py-3.5 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <form method="POST" action="{{ route('student.trash.restore', $archive) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                                                >
                                                    Pulihkan
                                                </button>
                                            </form>

                                            @if ($isLocked)
                                                <span
                                                    class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-medium text-amber-700"
                                                    title="Arsip sedang ditinjau Administrator"
                                                >
                                                    Ditinjau Admin
                                                </span>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="openDeleteModal(@js(route('student.trash.force-delete', $archive)), @js($archive->title), @js($formattedSize))"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 transition hover:bg-red-100"
                                                >
                                                    Hapus Permanen
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Vertical Cards (Zero Horizontal Overflow) --}}
                <div class="divide-y divide-neutral-200 md:hidden">
                    @foreach ($archives as $archive)
                        @php
                            $expiresAt = $archive->deleted_at->copy()->addDays($retentionDays);
                            $remainingDays = max(0, (int) ceil(now()->diffInSeconds($expiresAt, false) / 86400));
                            $formattedSize = \App\Support\ByteFormatter::format($archive->file_size_bytes);
                            $isLocked = $archive->moderation_status === \App\Enums\ModerationStatus::UnderReview;
                        @endphp
                        <div class="space-y-3 p-3.5 sm:p-4">
                            <div class="flex items-start gap-3">
                                <x-file-icon :extension="$archive->extension" size="h-6 w-6 mt-0.5" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="min-w-0 flex-1 truncate text-sm font-semibold text-neutral-900">{{ $archive->title }}</p>
                                        <span @class([
                                            'shrink-0 rounded-full border px-2 py-0.5 text-[10px] font-medium',
                                            'border-red-200 bg-red-50 text-red-700' => $remainingDays <= 3,
                                            'border-neutral-200 bg-neutral-100 text-neutral-600' => $remainingDays > 3,
                                        ])>
                                            {{ $remainingDays > 0 ? "Sisa {$remainingDays} hr" : 'Segera dihapus' }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 truncate text-xs text-neutral-600">
                                        {{ $archive->subject?->name ?? $archive->custom_subject_name ?? '-' }} · {{ $archive->category?->name ?? '-' }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-neutral-400">
                                        {{ strtoupper($archive->extension) }} · {{ $formattedSize }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2 border-t border-neutral-100 pt-2.5 text-xs">
                                <form method="POST" action="{{ route('student.trash.restore', $archive) }}" class="w-full">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex w-full items-center justify-center rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 hover:text-neutral-900"
                                    >
                                        Pulihkan
                                    </button>
                                </form>

                                @if ($isLocked)
                                    <span class="inline-flex w-full items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-[11px] font-medium text-amber-700">
                                        Ditinjau Admin
                                    </span>
                                @else
                                    <button
                                        type="button"
                                        @click="openDeleteModal(@js(route('student.trash.force-delete', $archive)), @js($archive->title), @js($formattedSize))"
                                        class="inline-flex w-full items-center justify-center rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 transition hover:opacity-90"
                                    >
                                        Hapus Permanen
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($archives->hasPages())
                    <div class="border-t border-neutral-200 px-6 py-3">
                        {{ $archives->links() }}
                    </div>
                @endif
            @endif
        </section>

        {{-- Destructive Modal 1: Single Permanent Delete --}}
        <div
            x-show="deleteModalOpen"
            x-transition.opacity
            style="display: none;"
            class="!mt-0 fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-modal-title"
        >
            <div @click.outside="deleteModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <div class="flex items-start gap-3.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" />
                            <path d="M12 9v4" />
                            <path d="M12 17h.01" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 id="delete-modal-title" class="text-base font-semibold text-neutral-900">
                            Hapus Permanen Arsip?
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-neutral-600">
                            Arsip <strong class="text-neutral-900" x-text="targetTitle"></strong> (<span x-text="targetSize"></span>) akan dihapus permanen beserta file fisiknya. Tindakan ini tidak dapat dibatalkan dan kuota Anda akan langsung bertambah.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                    >
                        Batal
                    </button>
                    <form method="POST" :action="targetUrl">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700"
                        >
                            Ya, Hapus Permanen
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Destructive Modal 2: Empty Trash --}}
        <div
            x-show="emptyModalOpen"
            x-transition.opacity
            style="display: none;"
            class="!mt-0 fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="empty-modal-title"
        >
            <div @click.outside="emptyModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <div class="flex items-start gap-3.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18" />
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                        </svg>
                    </span>
                    <div>
                        <h2 id="empty-modal-title" class="text-base font-semibold text-neutral-900">
                            Kosongkan Sampah?
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-neutral-600">
                            Seluruh <strong>{{ $deletableCount }} arsip</strong> di Sampah akan dihapus permanen dari server dan tidak dapat dipulihkan lagi. Kuota penyimpanan yang terpakai akan langsung dikembalikan.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="emptyModalOpen = false"
                        class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                    >
                        Batal
                    </button>
                    <form method="POST" action="{{ route('student.trash.empty') }}">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700"
                        >
                            Ya, Kosongkan Sampah
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
