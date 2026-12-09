@extends('layouts.app')

@section('title', 'Login')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <h1>Welcome Back.</h1>
        <p>Login to continue your FORMLAB journey.</p>

        @if ($errors->any())
            <p style="color: red;">{{ $errors->first() }}</p>
        @endif

        @if (session('success'))
            <p style="color: green;">{{ session('success') }}</p>
        @endif

        @include('auth.partials.google-button')

        <form action="{{ url('/login') }}" method="POST">
            @csrf

            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="{{ old('email') }}" autocomplete="email" required>

            <label>Password</label>
            @include('auth.partials.password-input', ['name' => 'password', 'placeholder' => 'Enter your password'])

            <a href="{{ route('password.request') }}" class="forgot-link">Lupa password?</a>
            <button type="submit">Login</button>
        </form>

        <p>Don't have an account? <a href="/register">Register</a></p>
    </div>
</section>

@include('auth.partials.password-eye')
@endsection