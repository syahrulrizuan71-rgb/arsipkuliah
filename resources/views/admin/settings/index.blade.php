@extends('layouts.admin')

@section('title', 'Pengaturan Sistem — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Pengaturan Sistem')

@section('content')
    <div class="space-y-6">
        <section class="rounded-xl border border-neutral-200 bg-white p-6">
            <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                    <div>
                        <label for="default_quota_mb" class="block text-sm font-medium text-neutral-700">
                            Kuota Default Mahasiswa (MB)
                        </label>
                        <input
                            id="default_quota_mb"
                            name="default_quota_mb"
                            type="number"
                            min="10"
                            max="10240"
                            required
                            value="{{ old('default_quota_mb', $default_quota_mb) }}"
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-neutral-500">
                            Diterapkan untuk mahasiswa baru saat disetujui (10–10.240 MB).
                        </p>
                        @error('default_quota_mb')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="max_file_size_mb" class="block text-sm font-medium text-neutral-700">
                            Maksimum Ukuran per File (MB)
                        </label>
                        <input
                            id="max_file_size_mb"
                            name="max_file_size_mb"
                            type="number"
                            min="1"
                            max="100"
                            required
                            value="{{ old('max_file_size_mb', $max_file_size_mb) }}"
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-neutral-500">
                            Batas maksimum 1 file arsip yang diunggah (1–100 MB).
                        </p>
                        @error('max_file_size_mb')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="trash_retention_days" class="block text-sm font-medium text-neutral-700">
                            Masa Retensi Sampah (Hari)
                        </label>
                        <input
                            id="trash_retention_days"
                            name="trash_retention_days"
                            type="number"
                            min="1"
                            max="365"
                            required
                            value="{{ old('trash_retention_days', $trash_retention_days) }}"
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-neutral-500">
                            Arsip di Trash lebih dari batas hari ini akan dihapus otomatis (1–365 hari).
                        </p>
                        @error('trash_retention_days')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="allowed_extensions" class="block text-sm font-medium text-neutral-700">
                        Ekstensi File yang Diizinkan
                    </label>
                    <textarea
                        id="allowed_extensions"
                        name="allowed_extensions"
                        rows="3"
                        required
                        placeholder="pdf, doc, docx, xls, xlsx, ppt, pptx, txt, jpg, jpeg, png, webp, zip, rar"
                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 font-mono text-xs text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >{{ old('allowed_extensions', $allowed_extensions_text) }}</textarea>
                    <p class="mt-1 text-xs text-neutral-500">
                        Pisahkan dengan koma tanpa titik. Sistem secara ketat memblokir ekstensi skrip/eksekusi berbahaya seperti
                        <code class="rounded bg-neutral-100 px-1 py-0.5 text-[11px] text-neutral-700">.php</code>,
                        <code class="rounded bg-neutral-100 px-1 py-0.5 text-[11px] text-neutral-700">.html</code>,
                        <code class="rounded bg-neutral-100 px-1 py-0.5 text-[11px] text-neutral-700">.js</code>,
                        <code class="rounded bg-neutral-100 px-1 py-0.5 text-[11px] text-neutral-700">.svg</code>,
                        <code class="rounded bg-neutral-100 px-1 py-0.5 text-[11px] text-neutral-700">.exe</code>, dan
                        <code class="rounded bg-neutral-100 px-1 py-0.5 text-[11px] text-neutral-700">.sh</code>.
                    </p>
                    @error('allowed_extensions')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($allowed_extensions as $ext)
                            <span class="inline-flex rounded-md border border-neutral-200 bg-neutral-50 px-2 py-0.5 font-mono text-[11px] text-neutral-700">
                                .{{ $ext }}
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-col gap-3 border-t border-neutral-200 pt-5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <div class="text-xs text-neutral-500">
                        @if ($last_updated_at)
                            Terakhir diperbarui pada {{ $last_updated_at->format('d M Y, H:i') }} WIB
                            @if ($last_updated_by)
                                oleh <span class="font-medium text-neutral-700">{{ $last_updated_by }}</span>
                            @endif
                        @else
                            Menggunakan pengaturan default sistem.
                        @endif
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
                    >
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
