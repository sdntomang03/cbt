@extends('errors.layout')
@section('title', 'Permintaan dibatasi')
@section('content')
    <div class="code">429</div>
    <h1>Terlalu banyak permintaan</h1>
    <p>Untuk keamanan, akses sementara dibatasi. Silakan tunggu beberapa saat lalu coba lagi.</p>
    <a href="{{ url('/') }}">Kembali ke beranda</a>
@endsection
