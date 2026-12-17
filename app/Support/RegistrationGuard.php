<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

/**
 * Pengaman anti-bot untuk halaman Register (tanpa CAPTCHA).
 *
 * 1. Jebakan (honeypot): kolom tersembunyi yang tidak terlihat manusia. Bot biasanya mengisinya.
 * 2. Jebakan waktu: form diisi terlalu cepat (< MIN_SECONDS) = bot. Token waktunya dienkripsi.
 * 3. Email sekali pakai (disposable) ditolak.
 * Batas jumlah pendaftaran per IP diatur lewat middleware throttle di routes/web.php.
 */
class RegistrationGuard
{
    /** Nama kolom jebakan. Sengaja tidak mirip kolom yang biasa diisi otomatis oleh browser (autofill). */
    public const HONEYPOT = 'contact_note';

    public const TIMER = 'form_token';

    /** Manusia butuh lebih dari 3 detik untuk mengisi nama, email, dan 2 password. */
    public const MIN_SECONDS = 3;

    /** Form yang dibuka lebih dari 2 jam lalu dianggap kedaluwarsa. */
    public const MAX_SECONDS = 7200;

    /** Domain email sekali pakai yang sering dipakai bot spam. */
    public const DISPOSABLE_DOMAINS = [
        'merepost.com', 'mailinator.com', 'guerrillamail.com', 'guerrillamail.net', 'sharklasers.com',
        '10minutemail.com', '10minutemail.net', 'tempmail.com', 'temp-mail.org', 'temp-mail.io',
        'yopmail.com', 'yopmail.net', 'trashmail.com', 'getnada.com', 'dispostable.com',
        'maildrop.cc', 'mintemail.com', 'throwawaymail.com', 'fakeinbox.com', 'emailondeck.com',
        'mohmal.com', 'tempail.com', 'tempr.email', 'discard.email', 'mailnesia.com',
        'spamgourmet.com', 'mytemp.email', 'inboxkitten.com', 'burnermail.io', 'moakt.com',
    ];

    /** Token waktu untuk ditaruh di form (berisi jam form dibuka, terenkripsi). */
    public static function token(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    /**
     * Apakah pengirim kemungkinan besar bot?
     * Mengembalikan alasan (untuk log), atau null kalau terlihat seperti manusia.
     */
    public static function botReason(Request $request): ?string
    {
        if (filled($request->input(self::HONEYPOT))) {
            return 'honeypot terisi';
        }

        try {
            $startedAt = (int) Crypt::decryptString((string) $request->input(self::TIMER));
        } catch (DecryptException $e) {
            return 'token waktu tidak ada / dipalsukan';
        }

        $seconds = now()->timestamp - $startedAt;

        if ($seconds < self::MIN_SECONDS) {
            return "diisi terlalu cepat ({$seconds} detik)";
        }

        return null;
    }

    /** Form sudah dibuka terlalu lama (token kedaluwarsa)? */
    public static function expired(Request $request): bool
    {
        try {
            $startedAt = (int) Crypt::decryptString((string) $request->input(self::TIMER));
        } catch (DecryptException $e) {
            return false; // sudah ditangani botReason()
        }

        return now()->timestamp - $startedAt > self::MAX_SECONDS;
    }

    public static function isDisposable(string $email): bool
    {
        $domain = strtolower(substr(strrchr($email, '@') ?: '', 1));

        return in_array($domain, self::DISPOSABLE_DOMAINS, true);
    }

    public static function logBlocked(Request $request, string $reason): void
    {
        Log::warning('Register diblokir (anti-bot)', [
            'reason' => $reason,
            'ip'     => $request->ip(),
            'email'  => $request->input('email'),
        ]);
    }
}