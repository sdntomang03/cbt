@extends('errors.layout')

@section('title', 'Terjadi gangguan')

@section('content')
    <div class="code">500</div>
    <h1>Terjadi gangguan</h1>
    <p>Permintaan tidak dapat diproses saat ini. Silakan coba kembali beberapa saat lagi.</p>
    <a href="{{ url('/') }}">Kembali ke beranda</a>
@endsection
