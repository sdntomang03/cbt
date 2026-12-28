@extends('errors.layout')
@section('title', 'Layanan tidak tersedia')
@section('content')
    <div class="code">503</div>
    <h1>Layanan sedang tidak tersedia</h1>
    <p>Sistem sedang dalam pemeliharaan atau mengalami kendala. Silakan coba lagi nanti.</p>
    <a href="{{ url('/') }}">Kembali ke beranda</a>
@endsection
