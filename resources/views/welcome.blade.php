@extends('layouts.guest')

@section('title', config('app.name', 'ARSIPKULIAH') . ' — STMIK IN Pekanbaru')

@section('content')
    <div class="mx-auto w-full max-w-3xl py-6">
        <div class="rounded-xl border border-neutral-200 bg-white p-8 sm:p-10">
            <div class="flex items-center gap-3">
                <img
                    src="{{ asset('images/logo-stmik-in.png') }}"
                    alt="Logo STMIK IN Pekanbaru"
                    class="h-11 w-11 shrink-0 object-contain"
                >
                <span class="inline-flex items-center rounded-full border border-neutral-200 bg-neutral-100 px-3 py-1 text-xs font-medium text-neutral-700">
                    STMIK IN Pekanbaru
                </span>
            </div>

            <h1 class="mt-4 text-2xl font-semibold tracking-tight text-neutral-900 sm:text-3xl">
                Pusat Arsip Digital Tugas &amp; Proyek Akademik Mahasiswa
            </h1>

            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-neutral-600">
                Simpan, kelompokkan berdasarkan mata kuliah dan semester, serta bagikan karya akademik secara aman
                khusus bagi komunitas mahasiswa terverifikasi STMIK IN Pekanbaru.
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800">
                            Buka Dashboard Admin
                        </a>
                    @elseif (auth()->user()->isActive())
                        <a href="{{ route('student.dashboard') }}" class="rounded-lg bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800">
                            Buka Dashboard Saya
                        </a>
                    @else
                        <a href="{{ route('verification.notice') }}" class="rounded-lg bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800">
                            Lihat Status Verifikasi
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="rounded-lg bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg border border-neutral-200 bg-white px-5 py-2.5 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50">
                        Daftar Mahasiswa
                    </a>
                @endauth
            </div>

            <div class="mt-8 grid grid-cols-1 gap-4 border-t border-neutral-200 pt-6 sm:grid-cols-3">
                <div>
                    <p class="text-sm font-semibold text-neutral-900">Terverifikasi Kampus</p>
                    <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                        Akses khusus mahasiswa STMIK IN Pekanbaru melalui verifikasi NIM dan foto KTM.
                    </p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-neutral-900">Privasi Terkendali</p>
                    <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                        Setiap file tersimpan aman di private storage dengan kendali penuh Privat atau Publik.
                    </p>
                </div>
                <div>
                    <p class="text-sm font-semibold text-neutral-900">Kuota {{ $systemDefaultQuotaLabel }} / Akun</p>
                    <p class="mt-1 text-xs leading-relaxed text-neutral-500">
                        Penyimpanan terukur per mahasiswa, hingga {{ $systemMaxFileSizeLabel }} per file untuk dokumen maupun arsip proyek.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
