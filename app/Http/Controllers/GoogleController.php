<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
            // Akun lama yang emailnya BELUM pernah terbukti milik pendaftarnya
            // (daftar pakai password, belum pernah login Google). Bisa jadi akun itu
            // didaftarkan orang lain memakai email ini. Password lamanya dimatikan dan
            // semua sesi login lain dikeluarkan, supaya hanya pemilik Gmail yang bisa masuk.
            if (! $user->google_id && ! $user->email_verified_at) {
                $user->forceFill([
                    'password'       => Str::random(40),
                    'remember_token' => Str::random(60),
                ]);

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                }

                $passwordReset = true;
            }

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

        if (! empty($passwordReset)) {
            return redirect('/')->with('success', 'Login berhasil dengan Google! Untuk keamanan, password lama akun ini dinonaktifkan. Kalau ingin login pakai password juga, buat password baru di halaman Profil.');
        }

        return redirect('/')->with('success', 'Login berhasil dengan Google!');
    }
}