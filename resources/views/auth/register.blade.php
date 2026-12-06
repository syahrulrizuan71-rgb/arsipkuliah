@extends('layouts.guest')

@section('title', 'Daftar Mahasiswa — ' . config('app.name', 'ARSIPKULIAH'))

@section('content')
    <div class="mx-auto w-full max-w-md sm:max-w-2xl lg:max-w-5xl">
        <div class="grid grid-cols-1 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm sm:rounded-2xl lg:grid-cols-12">
            {{-- Brand Panel (Compact Top Banner on Mobile/Tablet, Left Sidebar on Desktop) --}}
            <aside class="auth-panel-pattern bg-neutral-900 px-5 py-4 text-white sm:px-7 sm:py-5 lg:col-span-4 lg:flex lg:flex-col lg:justify-between lg:p-8">
                <div>
                    <div class="hidden items-center gap-3 lg:inline-flex">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white p-1.5 shadow-xs">
                            <img
                                src="{{ asset('images/logo-stmik-in.png') }}"
                                alt="Logo STMIK IN Pekanbaru"
                                class="h-full w-full object-contain"
                            >
                        </span>
                        <div>
                            <p class="text-sm font-semibold tracking-tight text-white">
                                {{ config('app.name', 'ARSIPKULIAH') }}
                            </p>
                            <p class="text-[11px] text-neutral-400">STMIK IN Pekanbaru</p>
                        </div>
                    </div>

                    <p class="text-[10px] font-medium tracking-wider text-neutral-400 uppercase lg:hidden">
                        STMIK IN Pekanbaru
                    </p>

                    <h2 class="mt-1 text-base font-semibold leading-snug tracking-tight text-white sm:text-lg lg:mt-8 lg:text-xl">
                        Buat akun arsip digital mahasiswa Anda.
                    </h2>
                    <p class="mt-3 hidden text-xs leading-relaxed text-neutral-400 lg:block">
                        Pendaftaran diverifikasi langsung oleh Administrator menggunakan NIM dan foto KTM agar ruang penyimpanan tetap eksklusif bagi mahasiswa STMIK IN Pekanbaru.
                    </p>

                    {{-- Compact Mobile/Tablet Step Pills --}}
                    <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] text-neutral-300 lg:hidden">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5">
                            <span class="font-semibold text-white">1</span> Data Akademik
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5">
                            <span class="font-semibold text-white">2</span> Foto KTM
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-0.5">
                            <span class="font-semibold text-white">3</span> Verifikasi Admin
                        </span>
                    </div>

                    {{-- Full Desktop Step List --}}
                    <ol class="mt-7 hidden space-y-4 text-xs text-neutral-300 lg:block">
                        <li class="flex items-start gap-3">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-[11px] font-semibold text-white">1</span>
                            <div>
                                <p class="font-medium text-white">Isi Data Akademik</p>
                                <p class="mt-0.5 text-[11px] text-neutral-400">Nama sesuai KTM, NIM unik, Prodi, dan Angkatan.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-[11px] font-semibold text-white">2</span>
                            <div>
                                <p class="font-medium text-white">Unggah Foto KTM</p>
                                <p class="mt-0.5 text-[11px] text-neutral-400">Disimpan aman di private storage &amp; tidak memotong kuota.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white/15 text-[11px] font-semibold text-white">3</span>
                            <div>
                                <p class="font-medium text-white">Verifikasi &amp; Aktif</p>
                                <p class="mt-0.5 text-[11px] text-neutral-400">Langsung mendapat kuota {{ $systemDefaultQuotaLabel }} setelah disetujui Admin.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="mt-8 hidden border-t border-white/10 pt-4 text-[11px] text-neutral-500 lg:block">
                    Verifikasi Kampus · STMIK IN Pekanbaru
                </div>
            </aside>

            {{-- Right Registration Form Panel --}}
            <div class="min-w-0 p-5 sm:p-8 lg:col-span-8">
                <div class="mb-5 sm:mb-6">
                    <h1 class="text-lg font-semibold tracking-tight text-neutral-900 sm:text-xl">Registrasi Mahasiswa</h1>
                    <p class="mt-1 text-xs text-neutral-500">
                        Lengkapi data akademik STMIK IN Pekanbaru dan unggah foto KTM untuk verifikasi Admin.
                    </p>
                </div>

                <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 sm:gap-4">
                        <div class="min-w-0">
                            <label for="name" class="block text-sm font-medium text-neutral-700">
                                Nama Lengkap
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                required
                                autofocus
                                placeholder="Nama sesuai KTM"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                            >
                            @error('name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="gender" class="block text-sm font-medium text-neutral-700">
                                Jenis Kelamin
                            </label>
                            <select
                                id="gender"
                                name="gender"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                                <option value="" disabled @selected(old('gender') === null || old('gender') === '')>Pilih jenis kelamin</option>
                                <option value="male" @selected(old('gender') === 'male')>Laki-laki</option>
                                <option value="female" @selected(old('gender') === 'female')>Perempuan</option>
                            </select>
                            @error('gender')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-neutral-700">
                                Email
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                placeholder="nama@email.com"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                            >
                            @error('email')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="nim" class="block text-sm font-medium text-neutral-700">
                                NIM
                            </label>
                            <input
                                id="nim"
                                name="nim"
                                type="text"
                                value="{{ old('nim') }}"
                                required
                                placeholder="Contoh: 2401001"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                            >
                            @error('nim')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="study_program" class="block text-sm font-medium text-neutral-700">
                                Program Studi
                            </label>
                            <input
                                id="study_program"
                                name="study_program"
                                type="text"
                                list="study-program-options"
                                value="{{ old('study_program') }}"
                                required
                                placeholder="Teknik Informatika"
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                            >
                            <datalist id="study-program-options">
                                <option value="Teknik Informatika"></option>
                                <option value="Sistem Informasi"></option>
                                <option value="Manajemen Informatika"></option>
                                <option value="Komputerisasi Akuntansi"></option>
                            </datalist>
                            @error('study_program')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="cohort_year" class="block text-sm font-medium text-neutral-700">
                                Angkatan
                            </label>
                            <input
                                id="cohort_year"
                                name="cohort_year"
                                type="number"
                                min="2010"
                                max="{{ now()->year + 1 }}"
                                value="{{ old('cohort_year', now()->year) }}"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                            @error('cohort_year')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-neutral-700">
                                Password
                            </label>
                            <x-password-input
                                id="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="Min. 8 karakter"
                            />
                            @error('password')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-sm font-medium text-neutral-700">
                                Konfirmasi Password
                            </label>
                            <x-password-input
                                id="password_confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                placeholder="Ulangi password"
                            />
                        </div>
                    </div>

                    {{-- KTM Upload with instant Alpine.js preview --}}
                    <div
                        x-data="{
                            previewUrl: null,
                            fileName: '',
                            fileSize: '',
                            handleFile(event) {
                                const file = event.target.files[0];
                                if (!file) {
                                    this.previewUrl = null;
                                    this.fileName = '';
                                    this.fileSize = '';
                                    return;
                                }
                                this.fileName = file.name;
                                this.fileSize = (file.size / 1024 / 1024).toFixed(2) + ' MB';
                                if (this.previewUrl) {
                                    URL.revokeObjectURL(this.previewUrl);
                                }
                                this.previewUrl = URL.createObjectURL(file);
                            }
                        }"
                        class="pt-1"
                    >
                        <label for="ktm" class="block text-sm font-medium text-neutral-700">
                            Unggah Foto KTM
                        </label>

                        <label
                            for="ktm"
                            class="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-neutral-300 bg-neutral-50 px-4 py-5 text-center transition hover:border-neutral-400 hover:bg-neutral-100/60"
                        >
                            <template x-if="!previewUrl">
                                <div class="flex flex-col items-center">
                                    <svg class="h-6 w-6 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                        <polyline points="17 8 12 3 7 8" />
                                        <line x1="12" x2="12" y1="3" y2="15" />
                                    </svg>
                                    <p class="mt-2 text-xs font-medium text-neutral-700">
                                        Klik untuk memilih foto KTM (JPG, JPEG, PNG · maks. 2 MB)
                                    </p>
                                </div>
                            </template>

                            <template x-if="previewUrl">
                                <div class="w-full min-w-0 space-y-2">
                                    <img
                                        :src="previewUrl"
                                        alt="Pratinjau foto KTM"
                                        class="mx-auto max-h-44 max-w-full rounded-lg border border-neutral-200 object-contain"
                                    >
                                    <p class="truncate text-xs font-medium text-neutral-700">
                                        <span x-text="fileName"></span> · <span x-text="fileSize"></span>
                                    </p>
                                    <p class="text-[11px] text-neutral-500">Klik area ini untuk mengganti foto</p>
                                </div>
                            </template>

                            <input
                                id="ktm"
                                name="ktm"
                                type="file"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                required
                                @change="handleFile($event)"
                                class="sr-only"
                            >
                        </label>

                        <p class="mt-1.5 text-xs text-neutral-500">
                            Foto KTM hanya untuk verifikasi kampus &amp; tidak mengurangi kuota penyimpanan.
                        </p>

                        @error('ktm')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800"
                    >
                        <span>Daftar &amp; Ajukan Verifikasi</span>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </button>
                </form>

                <div class="mt-5 border-t border-neutral-200 pt-4 text-center text-xs text-neutral-500 sm:mt-6 sm:pt-5">
                    <span>Sudah memiliki akun?</span>
                    <a href="{{ route('login') }}" class="mt-1 block font-medium text-neutral-900 underline underline-offset-4 hover:text-neutral-700 sm:mt-0 sm:ml-1 sm:inline">
                        Masuk di sini
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
