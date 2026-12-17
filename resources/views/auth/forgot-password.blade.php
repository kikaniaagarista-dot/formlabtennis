@extends('layouts.app')

@section('title', 'Lupa Password')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <h1>Lupa Password?</h1>
        <p>Masukkan email akunmu. Kami kirim link untuk membuat password baru.</p>

        @if ($errors->any())
            <p style="color: red;">{{ $errors->first() }}</p>
        @endif

        @if (session('success'))
            <p style="color: green;">{{ session('success') }}</p>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf

            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="{{ old('email') }}" autocomplete="email" required>

            <button type="submit">Kirim Link Reset</button>
        </form>

        <p>Ingat password? <a href="{{ route('login') }}">Kembali ke Login</a></p>
    </div>
</section>
@endsection

@section('title', 'Lupa Password')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <h1>Lupa Password?</h1>
        <p>Masukkan email akunmu. Kami kirim link untuk membuat password baru.</p>

        @if ($errors->any())
            <p style="color: red;">{{ $errors->first() }}</p>
        @endif

        @if (session('success'))
            <p style="color: green;">{{ session('success') }}</p>
        @endif

        <form action="{{ route('password.email') }}" method="POST">
            @csrf

            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="{{ old('email') }}" autocomplete="email" required>

            <button type="submit">Kirim Link Reset</button>
        </form>

        <p>Ingat password? <a href="{{ route('login') }}">Kembali ke Login</a></p>
    </div>
</section>
@endsection