@extends('errors.formlab')

@section('code', '419')
@section('title', 'Sesi sudah habis')
@section('message', 'Halaman ini dibiarkan terbuka terlalu lama, jadi demi keamanan sesinya berakhir. Muat ulang halaman lalu coba lagi.')

@section('actions')
    <button type="button" class="error-btn primary" onclick="history.back()">Kembali &amp; Coba Lagi</button>
    <a href="{{ url('/login') }}" class="error-btn">Login Ulang</a>
@endsection
