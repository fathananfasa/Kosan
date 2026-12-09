@extends('errors.layout')

@section('title', 'Sesi kedaluwarsa')
@section('code', '419')
@section('heading', 'Sesi kamu sudah kedaluwarsa.')
@section('message', 'Halaman ini dibuka terlalu lama atau keamanan sesi sudah diperbarui. Muat ulang halaman lalu coba lagi.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="homey-button">Muat ulang</button>
    <a href="{{ url('/') }}" class="homey-button-light">Ke beranda</a>
@endsection
