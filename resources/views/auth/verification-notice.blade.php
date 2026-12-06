@extends('layouts.guest')

@section('title', 'Status Verifikasi — ' . config('app.name', 'ARSIPKULIAH'))

@section('content')
    <div class="mx-auto w-full max-w-lg">
        <div class="rounded-xl border border-neutral-200 bg-white p-6 sm:p-8">
            @if ($user->status === \App\Enums\UserStatus::Pending)
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-amber-200 bg-amber-50 text-amber-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                    </span>

                    <div>
                        <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                            Menunggu Verifikasi
                        </span>
                        <h1 class="mt-2 text-xl font-semibold text-neutral-900">
                            Akun Sedang Diverifikasi Admin
                        </h1>
                        <p class="mt-1 text-sm text-neutral-600">
                            Terima kasih telah mendaftar. Administrator STMIK IN Pekanbaru sedang meninjau data NIM dan foto KTM Anda.
                        </p>
                    </div>
                </div>

                @if ($profile)
                    <dl class="mt-6 grid grid-cols-1 gap-3 rounded-xl border border-neutral-200 bg-neutral-50 p-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-neutral-500">Nama Lengkap</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">NIM</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $profile->nim }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Program Studi</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $profile->study_program }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Angkatan</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $profile->cohort_year }}</dd>
                        </div>
                    </dl>
                @endif

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-5">
                    <p class="text-xs text-neutral-500">
                        Anda dapat memeriksa halaman ini kembali nanti.
                    </p>
                    <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto">
                        @csrf
                        <button
                            type="submit"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 sm:w-auto"
                        >
                            Keluar
                        </button>
                    </form>
                </div>
            @elseif ($user->status === \App\Enums\UserStatus::Rejected)
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-red-200 bg-red-50 text-red-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" />
                            <path d="M12 9v4" />
                            <path d="M12 17h.01" />
                        </svg>
                    </span>

                    <div>
                        <span class="inline-flex rounded-full border border-red-200 bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700">
                            Verifikasi Ditolak
                        </span>
                        <h1 class="mt-2 text-xl font-semibold text-neutral-900">
                            Perlu Perbaikan Data Verifikasi
                        </h1>
                        <p class="mt-1 text-sm text-neutral-600">
                            Silakan perbaiki data akademik atau unggah ulang foto KTM yang lebih jelas, lalu kirim ulang pengajuan.
                        </p>
                    </div>
                </div>

                @if ($profile?->verification_note)
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4">
                        <p class="text-xs font-semibold text-red-700">Catatan dari Administrator:</p>
                        <p class="mt-1 text-sm text-red-800">{{ $profile->verification_note }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.resubmit') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="block text-sm font-medium text-neutral-700">
                                Nama Lengkap
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $user->name) }}"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                            @error('name')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-neutral-700">NIM</label>
                            <input
                                type="text"
                                value="{{ $profile?->nim }}"
                                disabled
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-neutral-100 px-3.5 py-2.5 text-sm text-neutral-500"
                            >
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
                                value="{{ old('cohort_year', $profile?->cohort_year) }}"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
                            >
                            @error('cohort_year')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="study_program" class="block text-sm font-medium text-neutral-700">
                                Program Studi
                            </label>
                            <input
                                id="study_program"
                                name="study_program"
                                type="text"
                                list="study-program-options"
                                value="{{ old('study_program', $profile?->study_program) }}"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none"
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
                    </div>

                    <div
                        x-data="{
                            previewUrl: null,
                            fileName: '',
                            handleFile(event) {
                                const file = event.target.files[0];
                                if (!file) {
                                    this.previewUrl = null;
                                    this.fileName = '';
                                    return;
                                }
                                this.fileName = file.name;
                                if (this.previewUrl) {
                                    URL.revokeObjectURL(this.previewUrl);
                                }
                                this.previewUrl = URL.createObjectURL(file);
                            }
                        }"
                    >
                        <label for="ktm" class="block text-sm font-medium text-neutral-700">
                            Unggah Ulang Foto KTM <span class="font-normal text-neutral-400">(opsional jika foto sebelumnya sudah jelas)</span>
                        </label>

                        <label
                            for="ktm"
                            class="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-neutral-300 bg-neutral-50 px-4 py-4 text-center transition hover:border-neutral-400"
                        >
                            <template x-if="!previewUrl">
                                <p class="text-xs font-medium text-neutral-600">
                                    Pilih foto KTM baru (JPG, JPEG, PNG · maks. 2 MB)
                                </p>
                            </template>
                            <template x-if="previewUrl">
                                <div class="space-y-2">
                                    <img :src="previewUrl" alt="Pratinjau KTM baru" class="mx-auto max-h-40 rounded-lg border border-neutral-200 object-contain">
                                    <p class="text-xs text-neutral-600" x-text="fileName"></p>
                                </div>
                            </template>
                            <input
                                id="ktm"
                                name="ktm"
                                type="file"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                @change="handleFile($event)"
                                class="sr-only"
                            >
                        </label>
                        @error('ktm')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-5">
                        <button
                            type="submit"
                            class="w-full rounded-lg bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
                        >
                            Kirim Ulang Verifikasi
                        </button>
                    </div>
                </form>

                <form method="POST" action="{{ route('logout') }}" class="mt-3 text-right">
                    @csrf
                    <button
                        type="submit"
                        class="text-xs font-medium text-neutral-500 underline underline-offset-4 hover:text-neutral-800"
                    >
                        Keluar dari akun
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection
