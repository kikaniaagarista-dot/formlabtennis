<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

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