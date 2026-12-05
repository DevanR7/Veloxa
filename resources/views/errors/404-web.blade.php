@extends('errors.layout')

@section('title', 'Halaman Tidak Ditemukan')
@section('badge', 'Tidak Ditemukan')
@section('code', '404')

@section('icon')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
        <path d="M14 2v4a2 2 0 0 0 2 2h4"/>
        <path d="M4 22h14a2 2 0 0 0 2-2V7.5L14.5 2H6a2 2 0 0 0-2 2v3"/>
        <circle cx="8" cy="15" r="4"/>
        <path d="m11 18 3 3"/>
    </svg>
@endsection

@section('message', 'Halaman publik yang Anda tuju tidak tersedia atau tautan yang Anda ikuti sudah kadaluarsa.')

@section('custom-buttons')
    <a href="javascript:history.back()" class="btn btn-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
        </svg>
        <span>Kembali</span>
    </a>
    <a href="/" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
        </svg>
        <span>Beranda Utama</span>
    </a>
@endsection
