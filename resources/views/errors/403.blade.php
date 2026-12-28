@extends('errors.layout')
@section('title', 'Akses ditolak')
@section('content')
    <div class="code">403</div>
    <h1>Akses ditolak</h1>
    <p>Anda tidak memiliki izin untuk membuka halaman ini.</p>
    <a href="{{ url('/') }}">Kembali ke beranda</a>
@endsection
