<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleController extends Controller
{
    /**
     * Kirim member ke halaman login Google.
     */
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Google mengembalikan member ke sini setelah memilih akun.
     */
    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect('/login')->withErrors([
                'email' => 'Login dengan Google dibatalkan atau gagal. Silakan coba lagi.',
            ]);
        }

        $email = Str::lower((string) $googleUser->getEmail());

        // Hanya terima email yang sudah diverifikasi Google (akun asli).
        if ($email === '' || ($googleUser->user['email_verified'] ?? true) === false) {
            return redirect('/login')->withErrors([
                'email' => 'Email akun Google ini belum terverifikasi.',
            ]);
        }

        // Cari akun: dulu pakai ID Google, kalau belum ada pakai email yang sama.
        $user = User::where('google_id', $googleUser->getId())->first()
            ?? User::where('email', $email)->first();

        if (! $user) {
            // Member baru → akun dibuat otomatis dari profil Google.
            $user = User::create([
                'name'      => $googleUser->getName() ?: Str::before($email, '@'),
                'email'     => $email,
                'password'  => Str::random(40), // sandi acak; member login lewat Google
                'role'      => 'member',
                'google_id' => $googleUser->getId(),
                'avatar'    => $googleUser->getAvatar(),
            ]);
        } else {
            // Akun lama → tautkan ke Google & perbarui foto profil.
            $user->forceFill([
                'google_id' => $googleUser->getId(),
                'avatar'    => $googleUser->getAvatar() ?: $user->avatar,
            ]);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()]);
        }

        $user->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect('/admin')->with('success', 'Welcome Admin!');
        }

        return redirect('/')->with('success', 'Login berhasil dengan Google!');
    }
}