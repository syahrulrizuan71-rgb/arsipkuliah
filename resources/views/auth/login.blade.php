@extends('layouts.guest')

@section('title', 'Masuk — ' . config('app.name', 'ARSIPKULIAH'))

@section('content')
    <div class="mx-auto w-full max-w-md sm:max-w-lg lg:max-w-4xl">
        <div class="grid grid-cols-1 overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm sm:rounded-2xl lg:grid-cols-12">
            {{-- Brand Panel (Compact Top Banner on Mobile/Tablet, Left Sidebar on Desktop) --}}
            <aside class="auth-panel-pattern bg-neutral-900 px-5 py-4 text-white sm:px-7 sm:py-5 lg:col-span-5 lg:flex lg:flex-col lg:justify-between lg:p-8">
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

                    <h2 class="mt-1 text-base font-semibold leading-snug tracking-tight text-white sm:text-lg lg:mt-8 lg:text-2xl">
                        Simpan &amp; kelola arsip kuliah Anda di satu tempat.
                    </h2>
                    <p class="mt-1.5 hidden text-xs leading-relaxed text-neutral-400 sm:block lg:mt-3">
                        Repositori digital terverifikasi bagi mahasiswa STMIK IN Pekanbaru untuk mengarsipkan tugas, makalah, laporan praktikum, hingga proyek pemrograman dengan aman.
                    </p>

                    <ul class="mt-7 hidden space-y-3.5 text-xs text-neutral-300 lg:block">
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-white/10 text-emerald-400">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                                </svg>
                            </span>
                            <span>Penyimpanan privat terisolasi dengan kuota {{ $systemDefaultQuotaLabel }} per akun.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-white/10 text-sky-400">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" />
                                    <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20" />
                                    <path d="M2 12h20" />
                                </svg>
                            </span>
                            <span>Berbagi karya di Katalog Publik khusus civitas terverifikasi.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-md bg-white/10 text-amber-400">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" />
                                </svg>
                            </span>
                            <span>Mendukung PDF, Word, Excel, PowerPoint, gambar, dan ZIP/RAR.</span>
                        </li>
                    </ul>
                </div>

                <div class="mt-8 hidden border-t border-white/10 pt-4 text-[11px] text-neutral-500 lg:block">
                    Komunitas Akademik · STMIK IN Pekanbaru
                </div>
            </aside>

            {{-- Right Login Form Panel --}}
            <div class="min-w-0 flex flex-col justify-center p-5 sm:p-8 lg:col-span-7 lg:p-10">
                <div class="mb-5 sm:mb-6">
                    <h1 class="text-lg font-semibold tracking-tight text-neutral-900 sm:text-2xl">
                        Masuk ke ARSIPKULIAH
                    </h1>
                    <p class="mt-1 text-xs text-neutral-500 sm:mt-1.5">
                        Gunakan alamat email atau NIM terdaftar Anda untuk melanjutkan.
                    </p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="identifier" class="block text-sm font-medium text-neutral-700">
                            Email atau NIM
                        </label>
                        <div class="relative mt-1.5">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-neutral-400" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                                    <circle cx="12" cy="7" r="4" />
                                </svg>
                            </span>
                            <input
                                id="identifier"
                                name="identifier"
                                type="text"
                                value="{{ old('identifier') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="contoh@stmik.ac.id atau 2401001"
                                class="block w-full rounded-lg border border-neutral-200 bg-white py-2.5 pr-3.5 pl-10 text-sm text-neutral-900 placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none"
                            >
                        </div>
                        @error('identifier')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-neutral-700">
                            Password
                        </label>
                        <x-password-input
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            placeholder="Masukkan password"
                            :with-icon="true"
                        />
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ forgotOpen: false }" class="space-y-2.5 pt-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-neutral-600">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    @checked(old('remember'))
                                    class="h-4 w-4 rounded border-neutral-300 text-neutral-900 focus:ring-neutral-900"
                                >
                                <span>Ingat saya</span>
                            </label>

                            <button
                                type="button"
                                @click="forgotOpen = !forgotOpen"
                                class="text-xs font-medium text-neutral-600 underline underline-offset-4 transition hover:text-neutral-900"
                            >
                                Lupa password?
                            </button>
                        </div>

                        <div
                            x-show="forgotOpen"
                            x-transition
                            style="display: none;"
                            class="rounded-lg border border-neutral-200 bg-neutral-50 px-3.5 py-2.5 text-xs leading-relaxed text-neutral-600"
                        >
                            Untuk keamanan akun kampus, reset password dilakukan melalui <strong>Administrator STMIK IN Pekanbaru</strong> (siapkan NIM / KTM Anda untuk mendapatkan password sementara).
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800"
                    >
                        <span>Masuk</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </button>
                </form>

                <div class="mt-5 border-t border-neutral-200 pt-4 text-center text-xs text-neutral-500 sm:mt-6 sm:pt-5">
                    <span>Belum punya akun?</span>
                    <a href="{{ route('register') }}" class="mt-1 block font-medium text-neutral-900 underline underline-offset-4 hover:text-neutral-700 sm:mt-0 sm:ml-1 sm:inline">
                        Daftar sebagai Mahasiswa STMIK IN
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
