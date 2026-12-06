@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Kedaluwarsa')
@section('heading', 'Sesi Halaman Kedaluwarsa')
@section('message', 'Token keamanan formulir atau sesi Anda telah berakhir karena halaman terlalu lama terbuka. Muat ulang halaman atau masuk kembali untuk melanjutkan.')

@section('icon')
    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10" />
        <polyline points="12 6 12 12 16 14" />
    </svg>
@endsection

@section('actions')
    <button
        type="button"
        onclick="window.location.reload()"
        class="rounded-lg bg-neutral-900 px-4 py-2.5 text-xs font-medium text-white transition hover:bg-neutral-800"
    >
        Muat Ulang Halaman
    </button>
    <a
        href="{{ route('login') }}"
        class="rounded-lg border border-neutral-200 bg-white px-4 py-2.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
    >
        Masuk Kembali
    </a>
@endsection
