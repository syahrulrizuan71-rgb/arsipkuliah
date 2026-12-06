@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')
@section('heading', 'Akses Ditolak')
@section('message', 'Anda tidak memiliki hak akses untuk membuka halaman atau melakukan tindakan ini. Pastikan Anda masuk menggunakan akun dengan peran yang sesuai.')

@section('icon')
    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
        <path d="M7 11V7a5 5 0 0 1 10 0v4" />
    </svg>
@endsection
