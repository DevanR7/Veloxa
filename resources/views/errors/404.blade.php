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

@section('message', 'Halaman atau rujukan data yang Anda cari tidak tersedia, sudah dipindahkan, atau tautan yang Anda masukkan tidak valid.')
