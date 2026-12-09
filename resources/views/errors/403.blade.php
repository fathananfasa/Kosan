@extends('errors.layout')

@section('title', 'Akses ditolak')
@section('code', '403')
@section('heading', 'Akses ditolak.')
@section('message', 'Kamu tidak punya izin untuk membuka halaman ini. Kalau kamu yakin ini keliru, coba masuk dengan akun yang sesuai.')

@section('actions')
    <a href="{{ url('/dashboard') }}" class="homey-button">Buka dasbor</a>
    <a href="{{ url('/') }}" class="homey-button-light">Cari kos</a>
@endsection
