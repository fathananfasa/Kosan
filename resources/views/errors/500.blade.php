@extends('errors.layout')

@section('title', 'Ada gangguan di server')
@section('code', '500')
@section('heading', 'Ada gangguan di server.')
@section('message', 'Kami tidak bisa memproses permintaanmu saat ini. Coba beberapa saat lagi — kalau masih gagal, hubungi pengelola Kostopia.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="homey-button">Coba lagi</button>
    <a href="{{ url('/') }}" class="homey-button-light">Ke beranda</a>
@endsection
