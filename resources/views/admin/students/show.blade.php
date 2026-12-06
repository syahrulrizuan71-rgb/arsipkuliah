@extends('layouts.admin')

@section('title', 'Detail Mahasiswa — ' . config('app.name', 'ARSIPKULIAH'))
@section('breadcrumb', 'Admin / Kelola Mahasiswa / Detail')

@section('content')
    @php
        $badgeClass = match ($student->status) {
            \App\Enums\UserStatus::Active => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            \App\Enums\UserStatus::Pending => 'border-amber-200 bg-amber-50 text-amber-700',
            \App\Enums\UserStatus::Rejected => 'border-red-200 bg-red-50 text-red-700',
            default => 'border-neutral-200 bg-neutral-100 text-neutral-600',
        };
        $isOverQuota = $quotaSummary['used_bytes'] > $quotaSummary['quota_bytes'];
    @endphp

    <div
        x-data="{
            deactivateModalOpen: false,
            resetPasswordModalOpen: false,
            copiedTempPass: false,
            async copyTempPassword(password) {
                const ok = await window.arsipCopyText(password);
                if (ok) {
                    this.copiedTempPass = true;
                    this.$dispatch('notify', { message: 'Password sementara berhasil disalin' });
                    setTimeout(() => this.copiedTempPass = false, 2200);
                } else {
                    this.$dispatch('notify', { message: 'Gagal menyalin password sementara.', type: 'error' });
                }
            }
        }"
        @keydown.escape.window="deactivateModalOpen = false; resetPasswordModalOpen = false"
    >
        <div class="space-y-6">
        @if (session('temporary_password'))
            <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-emerald-800">
                            Password Sementara Berhasil Dibuat
                        </h2>
                        <p class="mt-1 text-xs leading-relaxed text-emerald-700">
                            Password di bawah hanya ditampilkan <strong>satu kali</strong>. Segera berikan kepada <strong>{{ $student->name }}</strong> dan sarankan untuk menggantinya setelah login di menu Pengaturan.
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <code class="rounded-lg border border-emerald-200 bg-white px-3.5 py-2 font-mono text-sm font-semibold tracking-wider text-neutral-900 select-all">{{ session('temporary_password') }}</code>
                        <button
                            type="button"
                            @click="copyTempPassword(@js((string) session('temporary_password')))"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-neutral-900 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-neutral-800"
                        >
                            <span x-text="copiedTempPass ? 'Tersalin!' : 'Salin Password'">Salin Password</span>
                        </button>
                    </div>
                </div>
            </section>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a
                    href="{{ route('admin.students.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-neutral-500 hover:text-neutral-900"
                >
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                    <span>Kembali ke Daftar Mahasiswa</span>
                </a>
                <h1 class="mt-2 text-xl font-semibold text-neutral-900">{{ $student->name }}</h1>
            </div>

            <span class="inline-flex rounded-full border px-3 py-1 text-xs font-medium {{ $badgeClass }}">
                {{ $student->status->label() }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Left Column: Profile & Aggregate Stats --}}
            <div class="space-y-6 lg:col-span-2">
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Informasi Akademik</h2>

                    <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-neutral-500">Nama Lengkap</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $student->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Email</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">{{ $student->email }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">NIM</dt>
                            <dd class="mt-0.5 font-mono font-medium text-neutral-900">{{ $profile?->nim ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Program Studi &amp; Angkatan</dt>
                            <dd class="mt-0.5 font-medium text-neutral-900">
                                {{ $profile?->study_program ?? '-' }}
                                @if ($profile?->cohort_year)
                                    · {{ $profile->cohort_year }}
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Tanggal Bergabung</dt>
                            <dd class="mt-0.5 text-neutral-700">{{ $student->created_at?->format('d M Y, H:i') }} WIB</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-neutral-500">Diverifikasi Oleh</dt>
                            <dd class="mt-0.5 text-neutral-700">
                                {{ $profile?->verifier?->name ?? '-' }}
                                @if ($profile?->verified_at)
                                    <span class="block text-xs text-neutral-500">{{ $profile->verified_at->format('d M Y') }}</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-6 grid grid-cols-1 gap-2.5 border-t border-neutral-200 pt-5 sm:grid-cols-3 sm:gap-3 sm:text-center">
                        <div class="flex items-center justify-between rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2.5 sm:block sm:p-3">
                            <p class="text-xs text-neutral-500 sm:order-2 sm:text-[11px]">Arsip Aktif</p>
                            <p class="text-base font-semibold text-neutral-900 tabular-nums sm:text-lg">{{ $stats['active_archives'] }}</p>
                        </div>
                        <div class="flex items-center justify-between rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2.5 sm:block sm:p-3">
                            <p class="text-xs text-neutral-500 sm:text-[11px]">Arsip Publik</p>
                            <p class="text-base font-semibold text-neutral-900 tabular-nums sm:text-lg">{{ $stats['public_archives'] }}</p>
                        </div>
                        <div class="flex items-center justify-between rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2.5 sm:block sm:p-3">
                            <p class="text-xs text-neutral-500 sm:text-[11px]">Di Sampah</p>
                            <p class="text-base font-semibold text-neutral-900 tabular-nums sm:text-lg">{{ $stats['trashed_archives'] }}</p>
                        </div>
                    </div>

                    <p class="mt-4 text-xs text-neutral-500">
                        Privasi terlindungi: Administrator hanya melihat statistik agregat dan tidak memiliki akses ke daftar maupun isi arsip Privat mahasiswa.
                    </p>
                </section>

                {{-- Quota Management Card --}}
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Pengaturan Kuota Penyimpanan</h2>

                    <div class="mt-4 rounded-xl border border-neutral-200 bg-neutral-50 p-4">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-neutral-700">
                                Terpakai: {{ $quotaSummary['used_formatted'] }} dari {{ $quotaSummary['quota_formatted'] }}
                            </span>
                            <span class="font-semibold text-neutral-900">{{ $quotaSummary['percentage'] }}%</span>
                        </div>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-neutral-200">
                            <div
                                class="h-full rounded-full {{ $quotaSummary['bar_color'] }}"
                                @style(['width: '.$quotaSummary['percentage'].'%'])
                            ></div>
                        </div>
                        @if ($isOverQuota)
                            <p class="mt-2 text-xs text-amber-700">
                                Pemakaian saat ini melebihi batas kuota. Arsip lama tetap aman, namun mahasiswa tidak bisa mengunggah file baru sampai ruang di bawah batas.
                            </p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.students.quota', $student) }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="quota_mb" class="block text-sm font-medium text-neutral-700">
                                Batas Kuota Baru (MB)
                            </label>
                            <input
                                id="quota_mb"
                                name="quota_mb"
                                type="number"
                                min="10"
                                max="10240"
                                value="{{ old('quota_mb', $quotaMb) }}"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-neutral-200 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none sm:max-w-xs"
                            >
                            <p class="mt-1 text-xs text-neutral-500">
                                Minimal 10 MB, maksimal 10.240 MB (10 GB). Menurunkan kuota tidak akan menghapus arsip lama mahasiswa.
                            </p>
                            @error('quota_mb')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
                        >
                            Simpan Kuota
                        </button>
                    </form>
                </section>
            </div>

            {{-- Right Column: Account Status Controls --}}
            <div class="space-y-6">
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Status Akun</h2>
                    <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                        Menonaktifkan akun akan memblokir login mahasiswa dan menyembunyikan arsip publiknya sementara dari Katalog Publik.
                    </p>

                    <div class="mt-5">
                        @if ($student->status === \App\Enums\UserStatus::Active)
                            <button
                                type="button"
                                @click="deactivateModalOpen = true"
                                class="w-full rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-700 transition hover:bg-red-100"
                            >
                                Nonaktifkan Akun
                            </button>
                        @elseif ($student->status === \App\Enums\UserStatus::Inactive)
                            <form method="POST" action="{{ route('admin.students.status', $student) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="active">
                                <button
                                    type="submit"
                                    class="w-full rounded-lg bg-neutral-900 px-4 py-2.5 text-xs font-medium text-white transition hover:bg-neutral-800"
                                >
                                    Aktifkan Kembali Akun
                                </button>
                            </form>
                        @elseif ($profile)
                            <a
                                href="{{ route('admin.verifications.show', $profile) }}"
                                class="block w-full rounded-lg border border-neutral-200 bg-white px-4 py-2.5 text-center text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                            >
                                Tinjau di Halaman Verifikasi
                            </a>
                        @endif
                    </div>
                </section>
                <section class="rounded-xl border border-neutral-200 bg-white p-6">
                    <h2 class="text-sm font-semibold text-neutral-800">Keamanan &amp; Reset Password</h2>
                    <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                        Buat kata sandi sementara jika mahasiswa lupa password. Password lama akan langsung diganti dengan sandi sementara acak.
                    </p>

                    <div class="mt-5">
                        <button
                            type="button"
                            @click="resetPasswordModalOpen = true"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-4 py-2.5 text-xs font-medium text-neutral-800 transition hover:bg-neutral-50"
                        >
                            Reset Password Sementara
                        </button>
                    </div>
                </section>
            </div>
        </div>
        </div>

        {{-- Confirmation Modal: Reset Student Password --}}
        <div
            x-show="resetPasswordModalOpen"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="reset-password-modal-title"
        >
            <div @click.outside="resetPasswordModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <h2 id="reset-password-modal-title" class="text-base font-semibold text-neutral-900">
                    Reset Password Mahasiswa?
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-neutral-600">
                    Sistem akan membuatkan kata sandi sementara baru untuk <strong>{{ $student->name }}</strong> ({{ $profile?->nim ?? '-' }}). Password lama mahasiswa tidak lagi berlaku.
                </p>

                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-2.5">
                    <button
                        type="button"
                        @click="resetPasswordModalOpen = false"
                        class="w-full rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50 sm:w-auto"
                    >
                        Batal
                    </button>
                    <form method="POST" action="{{ route('admin.students.reset-password', $student) }}" class="w-full sm:w-auto">
                        @csrf
                        <button
                            type="submit"
                            class="w-full rounded-lg bg-neutral-900 px-4 py-2 text-xs font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
                        >
                            Ya, Buat Password Baru
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Destructive Modal: Deactivate Student Account (No window.confirm) --}}
        <div
            x-show="deactivateModalOpen"
            x-transition.opacity
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/50 p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="deactivate-modal-title"
        >
            <div @click.outside="deactivateModalOpen = false" class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-6 shadow-xl">
                <h2 id="deactivate-modal-title" class="text-base font-semibold text-neutral-900">
                    Nonaktifkan Akun Mahasiswa?
                </h2>
                <p class="mt-2 text-xs leading-relaxed text-neutral-600">
                    Akun <strong>{{ $student->name }}</strong> ({{ $profile?->nim ?? '-' }}) akan dinonaktifkan. Mahasiswa tidak dapat login dan seluruh arsip publik miliknya akan disembunyikan sementara dari Katalog Publik &amp; Favorit orang lain.
                </p>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="deactivateModalOpen = false"
                        class="rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-medium text-neutral-700 hover:bg-neutral-50"
                    >
                        Batal
                    </button>
                    <form method="POST" action="{{ route('admin.students.status', $student) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="inactive">
                        <button
                            type="submit"
                            class="rounded-lg bg-red-600 px-4 py-2 text-xs font-medium text-white transition hover:bg-red-700"
                        >
                            Ya, Nonaktifkan Akun
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
