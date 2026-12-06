@props(['categories', 'subjects', 'semesters'])

@php
    $reopenModal = old('_form') === 'upload_archive' && $errors->any();
    $defaultAcademicYear = now()->month >= 8
        ? now()->year.'/'.(now()->year + 1)
        : (now()->year - 1).'/'.now()->year;
    $initialSubject = old('subject_id') === null && old('custom_subject_name') ? 'other' : (string) old('subject_id', '');
    $initialVisibility = (string) old('visibility', 'private');
@endphp

<div
    x-data="{
        open: @js($reopenModal),
        dragging: false,
        submitting: false,
        title: @js((string) old('title', '')),
        subjectId: @js($initialSubject),
        visibility: @js($initialVisibility),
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
                this.fileError = 'Ukuran file melebihi batas maksimal ' + this.maxSizeLabel + '.';
            }
            if (!this.title.trim()) {
                this.title = file.name.replace(/\.[^/.]+$/, '').replace(/[_-]+/g, ' ').trim();
            }
        },
        onDrop(event) {
            this.dragging = false;
            const files = event.dataTransfer.files;
            if (!files || !files.length) return;
            const input = this.$refs.fileInput;
            const dt = new DataTransfer();
            dt.items.add(files[0]);
            input.files = dt.files;
            this.handleFile(files[0]);
        }
    }"
    @open-upload-modal.window="open = true"
    @keydown.escape.window="if (!submitting) open = false"
    x-show="open"
    style="display: none;"
    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-neutral-900/50 p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="upload-modal-title"
>
    <div
        @click.outside="if (!submitting) open = false"
        x-transition
        class="my-auto w-full max-w-2xl rounded-xl border border-neutral-200 bg-white shadow-xl"
    >
        {{-- Modal Header --}}
        <div class="flex items-center justify-between border-b border-neutral-200 px-6 py-4">
            <div>
                <h2 id="upload-modal-title" class="text-base font-semibold text-neutral-900">
                    Upload Arsip Baru
                </h2>
                <p class="mt-0.5 text-xs text-neutral-500">
                    1 Arsip = 1 File. Lengkapi metadata lalu tentukan privasi arsip Anda.
                </p>
            </div>
            <button
                type="button"
                @click="if (!submitting) open = false"
                class="rounded-lg p-1.5 text-neutral-400 transition hover:bg-neutral-100 hover:text-neutral-700"
                aria-label="Tutup modal upload"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        {{-- Upload Form --}}
        <form
            method="POST"
            action="{{ route('student.archives.store') }}"
            enctype="multipart/form-data"
            @submit="if (fileError) { $event.preventDefault(); return; } submitting = true;"
            class="max-h-[82vh] space-y-5 overflow-y-auto px-6 py-5"
        >
            @csrf
            <input type="hidden" name="_form" value="upload_archive">

            {{-- File Dropzone --}}
            <div>
                <label for="upload_file" class="block text-sm font-medium text-neutral-700">
                    Pilih File Arsip <span class="text-red-500">*</span>
                </label>

                <label
                    for="upload_file"
                    @dragover.prevent="dragging = true"
                    @dragleave.prevent="dragging = false"
                    @drop.prevent="onDrop($event)"
                    :class="dragging ? 'border-neutral-900 bg-neutral-100' : 'border-neutral-300 bg-neutral-50 hover:border-neutral-400'"
                    class="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed px-4 py-5 text-center transition"
                >
                    <svg class="h-6 w-6 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="17 8 12 3 7 8" />
                        <line x1="12" x2="12" y1="3" y2="15" />
                    </svg>

                    <template x-if="!fileName">
                        <div class="mt-2">
                            <p class="text-xs font-medium text-neutral-700">
                                Seret file ke sini atau klik untuk memilih
                            </p>
                            <p class="mt-1 text-[11px] text-neutral-500">
                                {{ $systemAllowedExtensionsDisplay ?? 'PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, JPG, JPEG, PNG, WEBP, ZIP, RAR' }}
                            </p>
                        </div>
                    </template>

                    <template x-if="fileName">
                        <div class="mt-2 space-y-0.5">
                            <p class="text-xs font-semibold text-neutral-900" x-text="fileName"></p>
                            <p class="text-[11px] text-neutral-500">
                                Ukuran: <span x-text="fileSizeText"></span> · Klik untuk mengganti file
                            </p>
                        </div>
                    </template>

                    <input
                        x-ref="fileInput"
                        id="upload_file"
                        name="file"
                        type="file"
                        accept="{{ $systemAllowedAcceptAttribute ?? '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.jpeg,.png,.webp,.zip,.rar' }}"
                        required
                        @change="handleFile($event.target.files[0])"
                        class="sr-only"
                    >
                </label>

                <p class="mt-1.5 text-xs text-neutral-500">
                    Maks {{ $systemMaxFileSizeLabel ?? '25 MB' }}. Project source code harap dikompres ke <code>.zip</code> / <code>.rar</code>.
                </p>

                <p x-show="fileError" x-text="fileError" style="display: none;" class="mt-1 text-xs text-red-600"></p>
                @error('file')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Metadata 2-Column Grid --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="upload_title" class="block text-sm font-medium text-neutral-700">
                        Judul Arsip <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="upload_title"
                        name="title"
                        type="text"
                        x-model="title"
                        required
                        maxlength="200"
                        placeholder="Contoh: Laporan Praktikum Basis Data Pertemuan 4"
                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >
                    @error('title')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="upload_category_id" class="block text-sm font-medium text-neutral-700">
                        Kategori <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="upload_category_id"
                        name="category_id"
                        required
                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                    >
                        <option value="">Pilih Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="upload_subject_id" class="block text-sm font-medium text-neutral-700">
                        Mata Kuliah <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="upload_subject_id"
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
                    <label for="upload_custom_subject_name" class="block text-sm font-medium text-neutral-700">
                        Nama Mata Kuliah (Manual) <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="upload_custom_subject_name"
                        name="custom_subject_name"
                        type="text"
                        value="{{ old('custom_subject_name') }}"
                        :required="subjectId === 'other'"
                        maxlength="150"
                        placeholder="Tuliskan nama mata kuliah"
                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >
                    @error('custom_subject_name')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="upload_semester_id" class="block text-sm font-medium text-neutral-700">
                        Semester <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="upload_semester_id"
                        name="semester_id"
                        required
                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                    >
                        <option value="">Pilih Semester</option>
                        @foreach ($semesters as $semester)
                            <option value="{{ $semester->id }}" @selected((string) old('semester_id') === (string) $semester->id)>
                                {{ $semester->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('semester_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="upload_academic_year" class="block text-sm font-medium text-neutral-700">
                        Tahun Akademik <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="upload_academic_year"
                        name="academic_year"
                        type="text"
                        value="{{ old('academic_year', $defaultAcademicYear) }}"
                        required
                        placeholder="2026/2027"
                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                    >
                    @error('academic_year')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="upload_description" class="block text-sm font-medium text-neutral-700">
                        Deskripsi Singkat <span class="font-normal text-neutral-400">(opsional)</span>
                    </label>
                    <textarea
                        id="upload_description"
                        name="description"
                        rows="2"
                        maxlength="2000"
                        placeholder="Catatan ringkas mengenai isi tugas atau proyek ini..."
                        class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Privacy Controls --}}
            <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                <p class="text-sm font-medium text-neutral-800">Pengaturan Privasi</p>

                <div class="mt-2.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label
                        :class="visibility === 'private' ? 'border-neutral-900 bg-white' : 'border-neutral-200 bg-white/60 hover:bg-white'"
                        class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 transition"
                    >
                        <input
                            type="radio"
                            name="visibility"
                            value="private"
                            x-model="visibility"
                            class="mt-0.5 h-4 w-4 border-neutral-300 text-neutral-900 focus:ring-neutral-900"
                        >
                        <span>
                            <span class="block text-sm font-medium text-neutral-900">Privat</span>
                            <span class="block text-xs text-neutral-500">Hanya Anda yang bisa melihat &amp; mengunduh.</span>
                        </span>
                    </label>

                    <label
                        :class="visibility === 'public' ? 'border-neutral-900 bg-white' : 'border-neutral-200 bg-white/60 hover:bg-white'"
                        class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 transition"
                    >
                        <input
                            type="radio"
                            name="visibility"
                            value="public"
                            x-model="visibility"
                            class="mt-0.5 h-4 w-4 border-neutral-300 text-neutral-900 focus:ring-neutral-900"
                        >
                        <span>
                            <span class="block text-sm font-medium text-neutral-900">Publik Kampus</span>
                            <span class="block text-xs text-neutral-500">Tampil bagi mahasiswa terverifikasi yang login.</span>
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
                            @checked(old('allow_download', '1') == '1')
                            class="h-4 w-4 rounded border-neutral-300 text-neutral-900 focus:ring-neutral-900"
                        >
                        <span>Izinkan mahasiswa lain mengunduh file ini</span>
                    </label>
                </div>
            </div>

            {{-- Footer Buttons --}}
            <div class="flex items-center justify-end gap-2.5 border-t border-neutral-200 pt-4">
                <button
                    type="button"
                    @click="if (!submitting) open = false"
                    class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    :disabled="submitting || fileError !== ''"
                    class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg x-show="submitting" style="display: none;" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" />
                    </svg>
                    <span x-text="submitting ? 'Mengunggah...' : 'Simpan Arsip'">Simpan Arsip</span>
                </button>
            </div>
        </form>
    </div>
</div>
