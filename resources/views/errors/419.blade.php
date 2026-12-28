@extends('errors.layout')
@section('title', 'Sesi berakhir')
@section('content')
    <div class="code">419</div>
    <h1>Sesi telah berakhir</h1>
    <p>Silakan muat ulang halaman dan coba kembali.</p>
    <a href="{{ url()->previous('/') }}">Muat ulang halaman</a>
@endsection
