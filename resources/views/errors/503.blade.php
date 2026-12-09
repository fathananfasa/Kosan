@extends('errors.layout')

@section('title', 'Layanan sedang tidak tersedia')
@section('code', '503')
@section('heading', 'Kami sedang berbenah sebentar.')
@section('message', 'Layanan Kostopia sedang tidak tersedia untuk sementara. Silakan kembali beberapa saat lagi.')

@section('actions')
    <button type="button" onclick="window.location.reload()" class="homey-button">Coba lagi</button>
    <a href="{{ url('/') }}" class="homey-button-light">Ke beranda</a>
@endsection
