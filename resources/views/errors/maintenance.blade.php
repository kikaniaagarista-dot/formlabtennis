@extends('errors.formlab')

@section('code', '503')
@section('title', 'Sedang maintenance')
@section('message', $message)

@section('actions')
    <button type="button" class="error-btn primary" onclick="location.reload()">Coba Lagi</button>
@endsection