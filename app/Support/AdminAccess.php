<?php

namespace App\Support;

use App\Models\User;

/**
 * Pengaman akun admin.
 *
 * ADMIN_EMAILS      → daftar email yang BOLEH jadi admin (pisahkan dengan koma).
 *                     Walaupun ada akun lain yang role-nya "admin" di database,
 *                     akun itu tetap ditolak kalau emailnya tidak ada di daftar ini.
 * ADMIN_GOOGLE_ONLY → true = admin hanya bisa masuk lewat tombol Google
 *                     (login email + password untuk admin dimatikan).
 */
class AdminAccess
{
    /** @return array<int, string> */
    public static function emails(): array
    {
        return config('services.admin.emails', []);
    }

    public static function googleOnly(): bool
    {
        return (bool) config('services.admin.google_only', false);
    }

    /** Boleh masuk halaman admin? */
    public static function allowed(?User $user): bool
    {
        if (! $user || $user->role !== 'admin') {
            return false;
        }

        // Daftar kosong = belum diatur → semua role admin boleh (perilaku lama).
        $emails = self::emails();

        return $emails === [] || in_array(strtolower($user->email), $emails, true);
    }
}