@extends('errors.layout')

@section('title', 'Belum Terautentikasi')
@section('badge', 'Belum Login')
@section('code', '401')

@section('icon')
    {{-- Lucide: Lock --}}
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
    </svg>
@endsection

@section('message', 'Anda belum terautentikasi atau sesi Anda tidak sah. Silakan masuk terlebih dahulu dengan akun terdaftar untuk mengakses halaman atau fitur ini.')

@section('custom-buttons')
    @php
        $host = request()->getHost();
        $clientDomain = env('CLIENT_DOMAIN');
        $adminDomain = env('ADMIN_DOMAIN');

        $isClient = request()->is('client*') 
            || ($clientDomain && $host === $clientDomain) 
            || str_starts_with($host, 'client.');

        $isAdmin = request()->is('velx*') 
            || ($adminDomain && $host === $adminDomain) 
            || str_starts_with($host, 'admin.');

        if ($isClient) {
            $loginUrl = Route::has('client.login') ? route('client.login') : '/client/login';
        } elseif ($isAdmin) {
            $loginUrl = Route::has('admin.login') ? route('admin.login') : '/velx/login';
        } else {
            $loginUrl = Route::has('login') ? route('login') : '/login';
        }
    @endphp

    <a href="javascript:history.back()" class="btn btn-secondary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
        </svg>
        <span>Kembali</span>
    </a>

    <a href="{{ $loginUrl }}" class="btn btn-primary">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
            <polyline points="10 17 15 12 10 7"/>
            <line x1="15" x2="3" y1="12" y2="12"/>
        </svg>
        <span>Masuk ke Akun</span>
    </a>
@endsection
