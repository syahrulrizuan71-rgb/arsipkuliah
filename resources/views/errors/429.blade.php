@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu Banyak Permintaan')
@section('heading', 'Terlalu Banyak Permintaan')
@section('message', 'Sistem membatasi frekuensi permintaan dari perangkat Anda demi keamanan. Mohon tunggu sekitar satu menit lalu coba kembali.')

@section('icon')
    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
        <path d="M12 9v4" />
        <path d="M12 17h.01" />
    </svg>
@endsection

@section('actions')
    <button
        type="button"
        onclick="window.location.reload()"
        class="rounded-lg bg-neutral-900 px-4 py-2.5 text-xs font-medium text-white transition hover:bg-neutral-800"
    >
        Coba Lagi
    </button>
    <button
        type="button"
        onclick="window.history.back()"
        class="rounded-lg border border-neutral-200 bg-white px-4 py-2.5 text-xs font-medium text-neutral-700 transition hover:bg-neutral-50"
    >
        Kembali
    </button>
@endsection
