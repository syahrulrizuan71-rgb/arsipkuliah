@extends('layouts.admin')

@section('title', 'Tinjau Mahasiswa — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Verifikasi Mahasiswa / Detail')

@section('content')
    <div x-data="{ zoomOpen: false }" class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a
                    href="{{ route('admin.verifications.index', ['status' => $profile->user->status->value]) }}"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-neutral-900"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    <span>Kembali ke Daftar Verifikasi</span>
                </a>
                <h1 class="mt-2 text-xl font-semibold text-neutral-900">
                    Tinjau Pendaftaran Mahasiswa
                </h1>
            </div>

            @php
                $badgeClass = match ($profile->user->status) {
                    \App\Enums\UserStatus::Active => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                    \App\Enums\UserStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
                    \App\Enums\UserStatus::Rejected => 'border-red-200 bg-red-50 text-red-700',
                    default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
                };
            @endphp
            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-medium {{ $badgeClass }}">
                {{ $profile->user->status->label() }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
            {{-- Academic Data & Decision --}}
            <div class="space-y-6 lg:col-span-3">
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Data Akademik Mahasiswa</h2>

                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-neutral-500">Nama Lengkap</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $profile->user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Email</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $profile->user->email }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">NIM</dt>
                            <dd class="mt-0.5 font-mono font-medium text-neutral-900">{{ $profile->nim }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Program Studi</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $profile->study_program }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Tahun Angkatan</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $profile->cohort_year }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Waktu Pendaftaran</dt>
                            <dd class="mt-0.5 text-neutral-700">{{ $profile->created_at?->format('d M Y, H:i') }} WIB</dd>
                        </div>
                        @if ($profile->verified_at)
                            <div>
                                <dt class="text-xs text-neutral-500">Diverifikasi Oleh</dt>
                                <dd class="mt-0.5 text-neutral-700">{{ $profile->verifier?->name ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-neutral-500">Waktu Keputusan</dt>
                                <dd class="mt-0.5 text-neutral-700">{{ $profile->verified_at->format('d M Y, H:i') }} WIB</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($profile->verification_note)
                        <div class="mt-5 rounded-lg border border-red-200 bg-red-50 p-3.5">
                            <p class="text-xs font-semibold text-red-700">Catatan Penolakan Sebelumnya:</p>
                            <p class="mt-1 text-sm text-red-800">{{ $profile->verification_note }}</p>
                        </div>
                    @endif
                </section>

                @if ($profile->user->status !== \App\Enums\UserStatus::Active)
                    <section class="rounded-xl border border-neutral-200 bg-white p-6">
                        <h2 class="text-sm font-semibold text-neutral-800">Keputusan Verifikasi</h2>
                        <p class="mt-1 text-xs text-neutral-500">
                            Menyetujui akun akan mengaktifkan mahasiswa serta membuat kuota penyimpanan awal sesuai pengaturan sistem (default {{ $systemDefaultQuotaLabel }}).
                        </p>

                        <div class="mt-5 border-b border-neutral-200 pb-5">
                            <form method="POST" action="{{ route('admin.verifications.approve', $profile) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M20 6 9 17l-5-5" />
                                    </svg>
                                    <span>Setujui &amp; Aktifkan Akun</span>
                                </button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('admin.verifications.reject', $profile) }}" class="mt-5 space-y-3">
                            @csrf
                            <div>
                                <label for="verification_note" class="block text-sm font-medium text-neutral-700">
                                    Alasan Penolakan <span class="text-red-600">*</span>
                                </label>
                                <textarea
                                    id="verification_note"
                                    name="verification_note"
                                    rows="3"
                                    required
                                    placeholder="Contoh: Foto KTM buram sehingga NIM tidak terbaca. Mohon unggah ulang foto KTM yang jelas."
                                    class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                                >{{ old('verification_note') }}</textarea>
                                @error('verification_note')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button
                                type="submit"
                                class="inline-flex w-full items-center justify-center rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-100 sm:w-auto"
                            >
                                Tolak Pendaftaran
                            </button>
                        </form>
                    </section>
                @endif
            </div>

            {{-- Secure Private Storage KTM Preview --}}
            <div class="lg:col-span-2">
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-neutral-800">Foto KTM</h2>
                        <button
                            type="button"
                            @click="zoomOpen = true"
                            class="text-xs font-medium text-neutral-600 underline underline-offset-4 hover:text-neutral-900"
                        >
                            Perbesar
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-neutral-500">
                        Disajikan aman dari private storage (khusus Administrator).
                    </p>

                    <div class="mt-4 overflow-hidden rounded-xl border border-neutral-200 bg-neutral-50">
                        <img
                            src="{{ route('admin.students.ktm', $profile) }}"
                            alt="Foto KTM {{ $profile->user->name }}"
                            @click="zoomOpen = true"
                            class="max-h-80 w-full cursor-zoom-in object-contain"
                        >
                    </div>
                </section>
            </div>
        </div>

        {{-- KTM Lightbox Modal --}}
        <div
            x-show="zoomOpen"
            x-transition.opacity
            @keydown.escape.window="zoomOpen = false"
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/75 p-4"
        >
            <div @click.outside="zoomOpen = false" class="relative max-h-[90vh] max-w-4xl overflow-hidden rounded-xl bg-white p-3 shadow-xl">
                <button
                    type="button"
                    @click="zoomOpen = false"
                    class="absolute top-4 right-4 rounded-lg bg-neutral-900/80 p-1.5 text-white hover:bg-neutral-900"
                    aria-label="Tutup pratinjau"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
                <img
                    src="{{ route('admin.students.ktm', $profile) }}"
                    alt="Foto KTM {{ $profile->user->name }}"
                    class="max-h-[82vh] w-auto rounded-lg object-contain"
                >
            </div>
        </div>
    </div>
@endsection
