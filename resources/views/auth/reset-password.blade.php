@extends('layouts.app')

@section('title', 'Buat Password Baru')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <h1>Password Baru.</h1>
        <p>Buat password baru untuk akun FORMLAB kamu.</p>

        @if ($errors->any())
            <p style="color: red;">{{ $errors->first() }}</p>
        @endif

        <form action="{{ route('password.update') }}" method="POST">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <label>Email Address</label>
            <input type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>

            <label>Password Baru</label>
            @include('auth.partials.password-input', ['name' => 'password', 'placeholder' => 'Minimal 8 karakter', 'autocomplete' => 'new-password'])

            <label>Ulangi Password Baru</label>
            @include('auth.partials.password-input', ['name' => 'password_confirmation', 'placeholder' => 'Ketik ulang password baru', 'autocomplete' => 'new-password'])

            <button type="submit">Simpan Password</button>
        </form>

        <p><a href="{{ route('login') }}">Kembali ke Login</a></p>
    </div>
</section>

@include('auth.partials.password-eye')
@endsection