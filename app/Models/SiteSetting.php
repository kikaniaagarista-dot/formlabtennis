<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan website sederhana (kunci → nilai), diatur dari halaman admin.
 */
class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Fitur yang punya saklar maintenance di Admin → Maintenance.
     * Tambah fitur baru cukup di daftar ini.
     */
    public const FEATURES = [
        'site' => [
            'label'   => 'Seluruh website',
            'info'    => 'Semua halaman member & publik ditutup. Admin tetap bisa login dan membuka panel.',
            'default' => 'Website FORMLAB sedang dalam perbaikan (maintenance). Silakan kembali beberapa saat lagi.',
        ],
        'payments' => [
            'label'   => 'Booking & pembayaran',
            'info'    => 'Member tidak bisa membuat booking baru dan tombol Pay Now disembunyikan. Pembayaran yang sudah berjalan tetap diproses.',
            'default' => 'Pembayaran sedang dalam perbaikan (maintenance). Silakan coba lagi beberapa saat lagi.',
        ],
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            return static::where('key', $key)->value('value') ?? $default;
        } catch (\Throwable $e) {
            // Tabel belum dibuat (migrate belum jalan) → anggap pengaturan default.
            return $default;
        }
    }

    public static function set(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** Apakah fitur ini sedang dinonaktifkan (maintenance)? */
    public static function paused(string $feature): bool
    {
        return static::get($feature . '_paused') === '1';
    }

    /** Pesan untuk member saat fitur ini dinonaktifkan. */
    public static function pausedMessage(string $feature): string
    {
        return static::get($feature . '_paused_message')
            ?: (self::FEATURES[$feature]['default'] ?? 'Fitur ini sedang dalam perbaikan.');
    }

    public static function paymentsPaused(): bool
    {
        return static::paused('payments');
    }

    public static function paymentsPausedMessage(): string
    {
        return static::pausedMessage('payments');
    }
}