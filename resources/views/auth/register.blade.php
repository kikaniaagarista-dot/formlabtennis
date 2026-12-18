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

            {{-- Anti-bot: kolom jebakan (tidak terlihat manusia) + token waktu. Jangan dihapus. --}}
            <div class="hp-field" aria-hidden="true">
                <label for="hp-website">Kosongkan kolom ini</label>
                <input type="text" id="hp-website" name="{{ \App\Support\RegistrationGuard::HONEYPOT }}" tabindex="-1" autocomplete="off">
            </div>

            <input type="hidden" name="{{ \App\Support\RegistrationGuard::TIMER }}" value="{{ \App\Support\RegistrationGuard::token() }}">
            <label>Full Name</label>
           <input type="text" name="name" placeholder="Enter your full name" value="{{ old('name') }}" autocomplete="name" maxlength="60" required>

            <label>Email Address</label>
            <input type="email" name="email" placeholder="Enter your email" value="{{ old('email') }}" autocomplete="email" required>

            <label>Password</label>
            @include('auth.partials.password-input', ['name' => 'password', 'placeholder' => 'Create a password', 'autocomplete' => 'new-password'])

            <label>Confirm Password</label>
            @include('auth.partials.password-input', ['name' => 'password_confirmation', 'placeholder' => 'Confirm your password', 'autocomplete' => 'new-password'])

            <p class="auth-consent">
                Dengan mendaftar, kamu menyetujui
                <a href="{{ route('terms') }}" target="_blank">Syarat &amp; Ketentuan</a> dan
                <a href="{{ route('privacy') }}" target="_blank">Kebijakan Privasi</a> FORMLAB.
            </p>

            <button type="submit">Create Account</button>
        </form>

        <p>Already have an account? <a href="/login">Login</a></p>
    </div>
</section>

@include('auth.partials.password-eye')

<style>
    .auth-consent {
        margin: 4px 0 14px;
        color: #777777;
        font-size: 12.5px;
        line-height: 1.6;
    }

    .auth-consent a {
        color: inherit;
        font-weight: 700;
        text-decoration: underline;
    }
    
    /* Kolom jebakan bot: disembunyikan dari manusia, tapi tetap ada di HTML. */
    .hp-field {
        position: absolute;
        left: -9999px;
        width: 1px;
        height: 1px;
        overflow: hidden;
    }
</style>
@endsection