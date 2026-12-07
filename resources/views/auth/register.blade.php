@extends('layouts.app')

@section('title', 'Register')

@section('content')
<section class="auth-section">
    <div class="auth-card">
        <h1>Create Account.</h1>
        <p>Join the FORMLAB tennis community.</p>

        @if ($errors->any())
            <p style="color: red;">{{ $errors->first() }}</p>
        @endif

        @include('auth.partials.google-button')

        <form action="{{ url('/register') }}" method="POST">
            @csrf

            <label>Full Name</label>
            <input type="text" name="name" placeholder="Enter your full name" value="{{ old('name') }}" autocomplete="name" required>

            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="{{ old('email') }}" autocomplete="email" required>

            <label>Password</label>
            @include('auth.partials.password-input', ['name' => 'password', 'placeholder' => 'Create a password', 'autocomplete' => 'new-password'])

            <label>Confirm Password</label>
            @include('auth.partials.password-input', ['name' => 'password_confirmation', 'placeholder' => 'Confirm your password', 'autocomplete' => 'new-password'])

            <button type="submit">Create Account</button>
        </form>

        <p>Already have an account? <a href="/login">Login</a></p>
    </div>
</section>

@include('auth.partials.password-eye')
@endsection