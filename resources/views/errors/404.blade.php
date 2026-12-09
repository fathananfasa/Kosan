@extends('errors.layout')

@section('title', 'Halaman tidak ditemukan')
@section('code', '404')
@section('heading', 'Halaman ini tidak ada.')
@section('message', 'Alamat yang kamu buka mungkin salah ketik, sudah dipindahkan, atau kosnya sudah tidak tayang lagi.')

@section('actions')
    <a href="{{ url('/') }}" class="homey-button">Cari kos</a>
    <a href="{{ url('/dashboard') }}" class="homey-button-light">Buka dasbor</a>
@endsection
