@extends('layouts.student')

@section('title', 'Edit Arsip — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Arsip Saya / Edit & Ganti File')

@section('content')
    @php
        $initialSubject = old('subject_id', $archive->subject_id);
        if ($initialSubject === null && filled(old('custom_subject_name', $archive->custom_subject_name))) {
            $initialSubject = 'other';
        }
        $initialVisibility = old('visibility', $archive->visibility->value);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a
                href="{{ route('student.archives.show', $archive) }}"
                class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-neutral-900"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m15 18-6-6 6-6" />
                </svg>
                <span>Kembali ke Detail Arsip</span>
            </a>
        </div>

        {{-- Card 1: Edit Metadata --}}
        <section
            x-data="{
                subjectId: @js((string) $initialSubject),
                visibility: @js((string) $initialVisibility)
            }"
            class="rounded-xl border border-neutral-200 bg-white p-6"
        >
            <h2 class="text-sm font-semibold text-neutral-800">Informasi Metadata &amp; Privasi</h2>
            <p class="mt-1 text-xs text-neutral-500">
                Ubah judul, pengelompokan akademik, atau visibilitas arsip Anda.
            </p>

            <form method="POST" action="{{ route('student.archives.update', $archive) }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="title" class="block text-sm font-medium text-neutral-700">
                            Judul Arsip <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="title"
                            name="title"
                            type="text"
                            value="{{ old('title', $archive->title) }}"
                            required
                            maxlength="200"
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                        @error('title')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="category_id" class="block text-sm font-medium text-neutral-700">
                            Kategori <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="category_id"
                            name="category_id"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $archive->category_id) === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="subject_id" class="block text-sm font-medium text-neutral-700">
                            Mata Kuliah <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="subject_id"
                            name="subject_id"
                            x-model="subjectId"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                            <option value="">Pilih Mata Kuliah</option>
                            @foreach ($subjects as $subject)
                                <option value="{{ $subject->id }}">
                                    {{ $subject->code ? $subject->code.' — ' : '' }}{{ $subject->name }}
                                </option>
                            @endforeach
                            <option value="other">Lainnya (Tulis Manual)</option>
                        </select>
                        @error('subject_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="subjectId === 'other'" x-transition style="display: none;" class="sm:col-span-2">
                        <label for="custom_subject_name" class="block text-sm font-medium text-neutral-700">
                            Nama Mata Kuliah (Manual) <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="custom_subject_name"
                            name="custom_subject_name"
                            type="text"
                            value="{{ old('custom_subject_name', $archive->custom_subject_name) }}"
                            :required="subjectId === 'other'"
                            maxlength="150"
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                        @error('custom_subject_name')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="semester_id" class="block text-sm font-medium text-neutral-700">
                            Semester <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="semester_id"
                            name="semester_id"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                            @foreach ($semesters as $semester)
                                <option value="{{ $semester->id }}" @selected((string) old('semester_id', $archive->semester_id) === (string) $semester->id)>
                                    {{ $semester->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('semester_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="academic_year" class="block text-sm font-medium text-neutral-700">
                            Tahun Akademik <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="academic_year"
                            name="academic_year"
                            type="text"
                            value="{{ old('academic_year', $archive->academic_year) }}"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >
                        @error('academic_year')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="block text-sm font-medium text-neutral-700">
                            Deskripsi Singkat
                        </label>
                        <textarea
                            id="description"
                            name="description"
                            rows="3"
                            maxlength="2000"
                            class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                        >{{ old('description', $archive->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                    <p class="text-sm font-medium text-neutral-800">Visibilitas</p>
                    <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label
                            :class="visibility === 'private' ? 'border-neutral-900 bg-white' : 'border-neutral-200 bg-white/60'"
                            class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3"
                        >
                            <input type="radio" name="visibility" value="private" x-model="visibility" class="mt-0.5 h-4 w-4 text-neutral-900">
                            <span>
                                <span class="block text-sm font-medium text-neutral-900">Privat</span>
                                <span class="block text-xs text-neutral-500">Hanya Anda yang dapat mengakses.</span>
                            </span>
                        </label>
                        <label
                            :class="visibility === 'public' ? 'border-neutral-900 bg-white' : 'border-neutral-200 bg-white/60'"
                            class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3"
                        >
                            <input type="radio" name="visibility" value="public" x-model="visibility" class="mt-0.5 h-4 w-4 text-neutral-900">
                            <span>
                                <span class="block text-sm font-medium text-neutral-900">Publik Kampus</span>
                                <span class="block text-xs text-neutral-500">Tampil bagi mahasiswa terverifikasi.</span>
                            </span>
                        </label>
                    </div>

                    <div x-show="visibility === 'public'" x-transition style="display: none;" class="mt-3 border-t border-neutral-200 pt-3">
                        <input type="hidden" name="allow_download" value="0">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-neutral-700">
                            <input
                                type="checkbox"
                                name="allow_download"
                                value="1"
                                @checked(old('allow_download', $archive->allow_download ? '1' : '0') == '1')
                                class="h-4 w-4 rounded border-neutral-300 text-neutral-900"
                            >
                            <span>Izinkan mahasiswa lain mengunduh file ini</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <a
                        href="{{ route('student.archives.show', $archive) }}"
                        class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-50"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-neutral-800"
                    >
                        Simpan Metadata
                    </button>
                </div>
            </form>
        </section>

        {{-- Card 2: Replace Physical File (FR-12) --}}
        <section
            x-data="{
                submitting: false,
                fileName: '',
                fileSizeText: '',
                fileError: '',
                maxBytes: @js($systemMaxFileSizeBytes ?? \App\Services\StorageQuotaService::DEFAULT_MAX_FILE_SIZE_BYTES),
                maxSizeLabel: @js($systemMaxFileSizeLabel ?? '25 MB'),
                formatBytes(bytes) {
                    if (!bytes) return '0 B';
                    const units = ['B', 'KB', 'MB', 'GB'];
                    const p = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1);
                    return (bytes / Math.pow(1024, p)).toFixed(p === 0 ? 0 : 1).replace(/\.0$/, '') + ' ' + units[p];
                },
                handleFile(file) {
                    this.fileError = '';
                    if (!file) {
                        this.fileName = '';
                        this.fileSizeText = '';
                        return;
                    }
                    this.fileName = file.name;
                    this.fileSizeText = this.formatBytes(file.size);
                    if (file.size > this.maxBytes) {
                        this.fileError = 'Ukuran file pengganti melebihi batas maksimal ' + this.maxSizeLabel + '.';
                    }
                }
            }"
            class="rounded-xl border border-neutral-200 bg-white p-6"
        >
            <h2 class="text-sm font-semibold text-neutral-800">Ganti File Fisik</h2>
            <p class="mt-1 text-xs text-neutral-500">
                File lama akan dihapus otomatis setelah file baru berhasil tersimpan. Sisa kuota saat ini: <strong>{{ $quotaSummary['remaining_formatted'] }}</strong>.
            </p>

            <div class="mt-4 flex items-center gap-3 rounded-xl border border-neutral-200 bg-neutral-50 p-3.5">
                <x-file-icon :extension="$archive->extension" size="h-5 w-5" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-medium text-neutral-900">File saat ini: {{ $archive->original_filename }}</p>
                    <p class="text-[11px] text-neutral-500">
                        {{ strtoupper($archive->extension) }} · {{ \App\Support\ByteFormatter::format($archive->file_size_bytes) }}
                    </p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ route('student.archives.replace-file', $archive) }}"
                enctype="multipart/form-data"
                @submit="if (fileError) { $event.preventDefault(); return; } submitting = true;"
                class="mt-4 space-y-4"
            >
                @csrf
                @method('PUT')

                <div>
                    <label
                        for="replace_file"
                        class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-neutral-300 bg-neutral-50 px-4 py-5 text-center transition hover:border-neutral-400"
                    >
                        <template x-if="!fileName">
                            <p class="text-xs font-medium text-neutral-700">
                                Klik untuk memilih file pengganti (Maks {{ $systemMaxFileSizeLabel ?? '25 MB' }})
                            </p>
                        </template>
                        <template x-if="fileName">
                            <div>
                                <p class="text-xs font-semibold text-neutral-900" x-text="fileName"></p>
                                <p class="mt-0.5 text-[11px] text-neutral-500">Ukuran: <span x-text="fileSizeText"></span></p>
                            </div>
                        </template>
                        <input
                            id="replace_file"
                            name="file"
                            type="file"
                            accept="{{ $systemAllowedAcceptAttribute ?? '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.webp,.zip,.rar' }}"
                            required
                            @change="handleFile($event.target.files[0])"
                            class="sr-only"
                        >
                    </label>
                    <p x-show="fileError" x-text="fileError" style="display: none;" class="mt-1.5 text-xs text-red-600"></p>
                    @error('file')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="submitting || Boolean(fileError)"
                        class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span x-text="submitting ? 'Mengganti File...' : 'Ganti File Arsip'">Ganti File Arsip</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
