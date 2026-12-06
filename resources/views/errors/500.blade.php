@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Kesalahan pada Server')
@section('heading', 'Terjadi Kesalahan pada Server')
@section('message', 'Permintaan Anda belum dapat diproses saat ini karena kendala internal server. Silakan coba beberapa saat lagi atau hubungi Administrator STMIK IN Pekanbaru bila masalah berlanjut.')

@section('icon')
    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect width="20" height="8" x="2" y="2" rx="2" ry="2" />
        <rect width="20" height="8" x="2" y="14" rx="2" ry="2" />
        <line x1="6" x2="6.01" y1="6" y2="6" />
        <line x1="6" x2="6.01" y1="18" y2="18" />
    </svg>
@endsection
