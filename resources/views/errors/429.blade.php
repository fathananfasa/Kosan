@extends('errors.layout')

@section('title', 'Terlalu banyak permintaan')
@section('code', '429')
@section('heading', 'Pelan-pelan dulu, ya.')
@section('message', 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar, lalu muat ulang halaman ini.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="homey-button">Muat ulang</button>
    <a href="{{ url('/') }}" class="homey-button-light">Ke beranda</a>
@endsection
