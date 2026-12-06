<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>@yield('code') — @yield('title') | {{ config('app.name', 'ARSIPKULIAH') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-stmik-in.png') }}">
        <x-pwa-head />

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @fonts
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <style>
                body { margin: 0; font-family: Inter, ui-sans-serif, system-ui, sans-serif; background: #fafafa; color: #171717; }
            </style>
        @endif
    </head>
    <body class="min-h-screen bg-neutral-50 font-sans text-neutral-900 antialiased">
        @php
            $primaryUrl = url('/');
            $primaryLabel = 'Kembali ke Beranda';

            try {
                if (auth()->check()) {
                    $authUser = auth()->user();

                    if ($authUser->isAdmin()) {
                        $primaryUrl = route('admin.dashboard');
                        $primaryLabel = 'Ke Dashboard Admin';
                    } elseif ($authUser->isActive()) {
                        $primaryUrl = route('student.dashboard');
                        $primaryLabel = 'Ke Dashboard Saya';
                    } else {
                        $primaryUrl = route('verification.notice');
                        $primaryLabel = 'Lihat Status Verifikasi';
                    }
                }
            } catch (\Throwable) {
                $primaryUrl = url('/');
                $primaryLabel = 'Kembali ke Beranda';
            }
        @endphp

        <div class="flex min-h-screen flex-col">
            <header class="border-b border-neutral-200 bg-white">
                <div class="mx-auto flex h-16 max-w-5xl items-center justify-between px-4 sm:px-6">
                    <a href="{{ $primaryUrl }}" class="flex items-center gap-2.5">
                        <img
                            src="{{ asset('images/logo-stmik-in.png') }}"
                            alt="Logo STMIK IN Pekanbaru"
                            class="h-9 w-9 shrink-0 object-contain"
                        >
                        <span class="text-sm font-semibold tracking-tight text-neutral-900">
                            {{ config('app.name', 'ARSIPKULIAH') }}
                        </span>
                    </a>
                </div>
            </header>

            <main class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
                <section class="w-full max-w-md rounded-xl border border-neutral-200 bg-white p-8 text-center shadow-xs">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl border border-neutral-200 bg-neutral-50 text-neutral-700">
                        @yield('icon')
                    </div>

                    <p class="mt-5 font-mono text-xs font-semibold uppercase tracking-widest text-neutral-500">
                        Kode Error @yield('code')
                    </p>

                    <h1 class="mt-2 text-xl font-semibold text-neutral-900">
                        @yield('heading')
                    </h1>

                    <p class="mt-2.5 text-sm leading-relaxed text-neutral-600">
                        @yield('message')
                    </p>

                    <div class="mt-6 flex flex-wrap items-center justify-center gap-2.5">
                        @hasSection('actions')
                            @yield('actions')
                        @else
                            <a
                                href="{{ $primaryUrl }}"
                                class="rounded-lg bg-neutral-900 px-4 py-2.5 text-xs font-medium text-white transition hover:bg-neutral-800"
                            >
                                {{ $primaryLabel }}
                            </a>
                            <button
                                type="button"
                                onclick="window.history.back()"
                                class="rounded-lg border border-neutral-200 bg-white px-4 py-2.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
                            >
                                Halaman Sebelumnya
                            </button>
                        @endif
                    </div>
                </section>
            </main>

            <footer class="border-t border-neutral-200 bg-white py-4">
                <div class="mx-auto max-w-5xl px-4 text-center text-xs text-neutral-500 sm:px-6">
                    {{ config('app.name', 'ARSIPKULIAH') }} · STMIK IN Pekanbaru
                </div>
            </footer>
        </div>
    </body>
</html>
