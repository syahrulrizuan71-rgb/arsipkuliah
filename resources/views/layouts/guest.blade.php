<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'ARSIPKULIAH'))</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo-stmik-in.png') }}">

        <x-pwa-head />
        <x-theme-init />
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen overflow-x-clip bg-neutral-50 font-sans text-neutral-900 antialiased">
        <x-toast />

        <div class="flex min-h-screen flex-col">
            <header class="pwa-safe-top sticky top-0 z-30 border-b border-neutral-200 bg-white">
                <div class="mx-auto flex h-14 max-w-5xl items-center justify-between gap-2 px-3.5 sm:h-16 sm:px-6">
                    <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2 sm:gap-2.5">
                        <img
                            src="{{ asset('images/logo-stmik-in.png') }}"
                            alt="Logo STMIK IN Pekanbaru"
                            class="h-8 w-8 shrink-0 object-contain sm:h-9 sm:w-9"
                        >
                        <div class="min-w-0">
                            <span class="block truncate text-xs font-semibold leading-none tracking-tight text-neutral-900 sm:text-sm">
                                {{ config('app.name', 'ARSIPKULIAH') }}
                            </span>
                            <span class="mt-0.5 block truncate text-[10px] leading-none text-neutral-500 sm:text-[11px]">
                                STMIK IN Pekanbaru
                            </span>
                        </div>
                    </a>

                    <nav class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        <x-theme-toggle size="sm" />
                        @auth
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="whitespace-nowrap rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-neutral-800 sm:px-3.5 sm:py-2">
                                    Dashboard Admin
                                </a>
                            @elseif (auth()->user()->isActive())
                                <a href="{{ route('student.dashboard') }}" class="whitespace-nowrap rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-neutral-800 sm:px-3.5 sm:py-2">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('verification.notice') }}" class="whitespace-nowrap rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50 sm:px-3.5 sm:py-2">
                                    Status Verifikasi
                                </a>
                            @endif
                        @else
                            <a
                                href="{{ route('login') }}"
                                @class([
                                    'whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-medium transition sm:px-3.5 sm:py-2',
                                    'bg-neutral-100 text-neutral-900' => request()->routeIs('login'),
                                    'text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900' => ! request()->routeIs('login'),
                                ])
                            >
                                Masuk
                            </a>
                            <a href="{{ route('register') }}" class="whitespace-nowrap rounded-lg bg-neutral-900 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-neutral-800 sm:px-3.5 sm:py-2">
                                Daftar<span class="hidden sm:inline"> Mahasiswa</span>
                            </a>
                        @endauth
                    </nav>
                </div>
            </header>

            <main class="flex flex-1 flex-col justify-center px-3.5 py-6 sm:px-6 sm:py-10">
                @unless (request()->routeIs('offline'))
                    <x-pwa-install-banner class="mx-auto mb-4 w-full max-w-3xl" />
                @endunless

                @yield('content')
            </main>

            <footer class="pwa-safe-bottom border-t border-neutral-200 bg-white py-3.5 sm:py-4">
                <div class="mx-auto max-w-5xl px-3.5 text-center text-[11px] text-neutral-500 sm:px-6 sm:text-xs">
                    {{ config('app.name', 'ARSIPKULIAH') }} · STMIK IN Pekanbaru
                </div>
            </footer>
        </div>
    </body>
</html>
