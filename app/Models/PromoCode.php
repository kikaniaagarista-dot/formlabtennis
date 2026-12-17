<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Kode promo yang dibuat admin, dipakai member saat booking.
 */
class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'type',
        'value',
        'max_uses',
        'one_per_member',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'one_per_member' => 'boolean',
        'is_active'      => 'boolean',
        'starts_at'      => 'date',
        'ends_at'        => 'date',
    ];

    /** Total minimal yang tetap harus dibayar setelah diskon. */
    public const MIN_TOTAL = 1000;

    /** Cari kode (tidak peka huruf besar/kecil). */
    public static function findByCode(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::where('code', $code)->first();
    }

    /** Berapa kali kode ini sudah dipakai (booking yang tidak dibatalkan). */
    public function usedCount(): int
    {
        return Booking::where('promo_code', $this->code)
            ->where('status', '!=', 'cancelled')
            ->count();
    }

    /**
     * Cek apakah kode boleh dipakai member ini.
     * Mengembalikan pesan error, atau null kalau boleh.
     */
    public function problemFor(User $user): ?string
    {
        $today = now('Asia/Makassar')->toDateString();

        if (! $this->is_active) {
            return 'Kode promo sudah tidak aktif.';
        }

        if ($this->starts_at && $today < $this->starts_at->toDateString()) {
            return 'Kode promo belum bisa dipakai.';
        }

        if ($this->ends_at && $today > $this->ends_at->toDateString()) {
            return 'Kode promo sudah kedaluwarsa.';
        }

        if ($this->max_uses !== null && $this->usedCount() >= $this->max_uses) {
            return 'Kuota kode promo sudah habis.';
        }

        if ($this->one_per_member && Booking::where('promo_code', $this->code)
                ->where('user_id', $user->id)
                ->where('status', '!=', 'cancelled')
                ->exists()) {
            return 'Kamu sudah pernah memakai kode promo ini.';
        }

        return null;
    }

    /** Potongan harga untuk subtotal tertentu (tidak membuat total di bawah MIN_TOTAL). */
    public function discountFor(int $subtotal): int
    {
        $discount = $this->type === 'fixed'
            ? (int) $this->value
            : (int) floor($subtotal * $this->value / 100);

        return max(0, min($discount, $subtotal - self::MIN_TOTAL));
    }

    /** Teks singkat, misalnya "10%" atau "Rp50.000". */
    public function label(): string
    {
        return $this->type === 'fixed'
            ? 'Rp' . number_format($this->value, 0, ',', '.')
            : $this->value . '%';
    }
}