@extends('layouts.guest')

@section('title', 'Offline — ' . config('app.name', 'ARSIPKULIAH'))

@section('content')
    <div class="mx-auto w-full max-w-md py-4 sm:py-8">
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 text-center shadow-xs sm:p-8">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-amber-200 bg-amber-50 text-amber-600">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20h.01" />
                    <path d="M8.5 16.429a5 5 0 0 1 7 0" />
                    <path d="M5 12.859a10 10 0 0 1 5.17-2.69" />
                    <path d="M19 12.859a10 10 0 0 0-2.007-1.523" />
                    <path d="M2 8.82a15 15 0 0 1 4.177-2.643" />
                    <path d="M22 8.82a15 15 0 0 0-11.288-3.764" />
                    <path d="m2 2 20 20" />
                </svg>
            </div>

            <h1 class="mt-4 text-lg font-semibold tracking-tight text-neutral-900 sm:text-xl">
                Tidak Ada Koneksi Internet
            </h1>

            <p class="mt-2 text-xs leading-relaxed text-neutral-600 sm:text-sm">
                ARSIPKULIAH memerlukan koneksi jaringan untuk membuka arsip pribadi, unggahan, dan notifikasi terbaru dengan aman.
            </p>

            <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
                <button
                    type="button"
                    onclick="window.location.reload()"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 sm:w-auto"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8" />
                        <path d="M21 3v5h-5" />
                        <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16" />
                        <path d="M8 16H3v5" />
                    </svg>
                    <span>Coba Lagi</span>
                </button>
                <a
                    href="{{ route('home') }}"
                    class="inline-flex w-full items-center justify-center rounded-lg border border-neutral-200 bg-white px-4 py-2.5 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50 sm:w-auto"
                >
                    Ke Beranda
                </a>
            </div>
        </div>
    </div>
@endsection
