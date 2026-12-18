<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Batas percobaan login: per alamat internet DAN per email.
        // Jadi akun tertentu tetap terlindungi walaupun penyerang berganti-ganti alamat internet.
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(10)->by('login-ip:' . $request->ip()),
                Limit::perMinute(5)->by('login-email:' . $email),
            ];
        });
        
        // Isi email "Lupa password" dalam Bahasa Indonesia.
        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);

            return (new MailMessage)
                ->subject('Reset Password Akun FORMLAB')
                ->greeting('Halo, ' . $notifiable->name . '!')
                ->line('Kami menerima permintaan untuk membuat password baru akun FORMLAB kamu.')
                ->action('Buat Password Baru', $url)
                ->line('Link ini berlaku selama 60 menit.')
                ->line('Kalau kamu tidak meminta reset password, abaikan saja email ini. Password lamamu tetap aman.')
                ->salutation('Salam, FORMLAB Tennis');
        });
    }
}