@extends('errors.layout')
@section('title', 'Halaman tidak ditemukan')
@section('content')
    <div class="code">404</div>
    <h1>Halaman tidak ditemukan</h1>
    <p>Halaman yang Anda cari mungkin telah dipindahkan atau alamatnya tidak tersedia.</p>
    <a href="{{ url('/') }}">Kembali ke beranda</a>
@endsection
