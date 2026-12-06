@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman atau Arsip Tidak Ditemukan')
@section('heading', 'Halaman atau Arsip Tidak Ditemukan')
@section('message', 'Tautan yang Anda buka mungkin salah ketik, arsip sudah dipindahkan ke Sampah, atau akses privasinya telah diubah oleh pemiliknya.')

@section('icon')
    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="11" cy="11" r="8" />
        <path d="m21 21-4.3-4.3" />
        <path d="M8 11h6" />
    </svg>
@endsection
