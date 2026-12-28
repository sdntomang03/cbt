@extends('errors.layout')
@section('title', 'Gangguan sistem')
@section('content')
    <div class="code">500</div>
    <h1>Sistem sedang mengalami gangguan</h1>
    <p>Permintaan Anda tidak dapat diproses. Tim kami sedang menangani masalah ini.</p>
    <a href="{{ url('/') }}">Kembali ke beranda</a>
@endsection
