<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\PromoCode;
use App\Models\User;
use App\Notifications\LevelChanged;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Level member FORMLAB.
 *
 * - Naik level berdasarkan jumlah sesi yang SUDAH dijalani (booking lunas, tanggal sudah lewat).
 * - Beli paket 6 sesi (lunas) → langsung minimal Rally.
 * - Pertama kali mencapai sebuah level → dapat voucher diskon pribadi.
 * - 14 hari tidak latihan → turun 1 level (peringatan di hari ke-7).
 *   Tidak turun selama member masih punya jadwal lunas yang akan datang
 *   (termasuk jadwal yang dipindah oleh FORMLAB).
 * - Setelah turun, latihan lagi 1x → level kembali sesuai jumlah sesinya.
 */
class MemberLevel
{
    /** Urutan level (rendah → tinggi). Ubah angka di sini kalau aturan berubah. */
    public const LEVELS = [
        'rookie' => ['label' => 'Rookie', 'icon' => '🎾', 'sessions' => 0,  'discount' => 0,  'color' => '#9aa596'],
        'rally'  => ['label' => 'Rally',  'icon' => '🟢', 'sessions' => 6,  'discount' => 10, 'color' => '#22c55e'],
        'volley' => ['label' => 'Volley', 'icon' => '🔵', 'sessions' => 10, 'discount' => 15, 'color' => '#3b82f6'],
        'smash'  => ['label' => 'Smash',  'icon' => '🟣', 'sessions' => 15, 'discount' => 20, 'color' => '#a855f7'],
        'ace'    => ['label' => 'Ace',    'icon' => '🏆', 'sessions' => 25, 'discount' => 25, 'color' => '#f5c518'],
    ];

    public const INACTIVE_DAYS = 14;

    public const WARNING_DAYS = 7;

    public const VOUCHER_DAYS = 30;

    public const VOUCHER_MAX_DISCOUNT = 100000;

    public static function info(?string $level): array
    {
        $key = array_key_exists((string) $level, self::LEVELS) ? $level : 'rookie';

        return ['key' => $key] + self::LEVELS[$key];
    }

    public static function rank(?string $level): int
    {
        $index = array_search($level, array_keys(self::LEVELS), true);

        return $index === false ? 0 : $index;
    }

    public static function byRank(int $rank): string
    {
        $keys = array_keys(self::LEVELS);

        return $keys[max(0, min($rank, count($keys) - 1))];
    }

    /** Level yang pantas untuk jumlah sesi tertentu. */
    public static function forSessions(int $sessions): string
    {
        $level = 'rookie';

        foreach (self::LEVELS as $key => $config) {
            if ($sessions >= $config['sessions']) {
                $level = $key;
            }
        }

        return $level;
    }

    /** Level berikutnya (null kalau sudah Ace). */
    public static function next(string $level): ?string
    {
        $keys = array_keys(self::LEVELS);
        $index = self::rank($level);

        return $keys[$index + 1] ?? null;
    }

    private static function today(): string
    {
        return now('Asia/Makassar')->toDateString();
    }

    /** Booking lunas milik member (tidak dibatalkan). */
    private static function paidBookings(User $user)
    {
        return Booking::where('user_id', $user->id)
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled');
    }

    /** Jumlah sesi yang sudah dijalani (jadwal booking lunas yang tanggalnya sudah lewat). */
    public static function completedSessions(User $user): int
    {
        return DB::table('booking_schedules')
            ->join('bookings', 'bookings.id', '=', 'booking_schedules.booking_id')
            ->join('class_schedules', 'class_schedules.id', '=', 'booking_schedules.schedule_id')
            ->where('bookings.user_id', $user->id)
            ->where('bookings.payment_status', 'paid')
            ->where('bookings.status', '!=', 'cancelled')
            ->whereDate('class_schedules.schedule_date', '<', self::today())
            ->count();
    }

    /** Tanggal latihan terakhir. */
    public static function lastTrained(User $user): ?string
    {
        $date = DB::table('booking_schedules')
            ->join('bookings', 'bookings.id', '=', 'booking_schedules.booking_id')
            ->join('class_schedules', 'class_schedules.id', '=', 'booking_schedules.schedule_id')
            ->where('bookings.user_id', $user->id)
            ->where('bookings.payment_status', 'paid')
            ->where('bookings.status', '!=', 'cancelled')
            ->whereDate('class_schedules.schedule_date', '<', self::today())
            ->max('class_schedules.schedule_date');

        return $date ? Carbon::parse($date)->toDateString() : null;
    }

    /** Masih punya jadwal lunas yang akan datang? */
    public static function hasUpcoming(User $user): bool
    {
        return self::paidBookings($user)
            ->whereHas('schedules', fn ($q) => $q->whereDate('schedule_date', '>=', self::today()))
            ->exists();
    }

    /** Pernah membeli (dan melunasi) paket 6 sesi? */
    public static function boughtSixPack(User $user): bool
    {
        return self::paidBookings($user)->where('payment_method', 'monthly_6')->exists();
    }

    /** Level yang "berhak" didapat dari riwayat latihan. */
    public static function earned(User $user): string
    {
        $level = self::forSessions(self::completedSessions($user));

        if (self::boughtSixPack($user) && self::rank($level) < self::rank('rally')) {
            $level = 'rally';
        }

        return $level;
    }

    /** Hari sejak latihan terakhir (atau sejak terakhir turun level, supaya turunnya bertahap per 14 hari). */
    public static function idleDays(User $user): int
    {
        $from = collect([
            $user->last_trained_at ? Carbon::parse($user->last_trained_at, 'Asia/Makassar') : null,
            $user->level_dropped_at?->copy()->timezone('Asia/Makassar'),
        ])->filter()->max();

        if (! $from) {
            return 0;
        }

        return (int) $from->copy()->startOfDay()->diffInDays(now('Asia/Makassar')->startOfDay());
    }

    /** Hari tersisa sebelum level turun (null kalau tidak akan turun). */
    public static function daysBeforeDrop(User $user): ?int
    {
        if ($user->role !== 'member' || self::rank($user->level) === 0 || self::hasUpcoming($user)) {
            return null;
        }

        return max(0, self::INACTIVE_DAYS - self::idleDays($user));
    }

    /**
     * Perbarui level satu member. Aman dipanggil berkali-kali.
     * Mengembalikan 'up', 'down', 'warned', atau null.
     */
    public static function sync(User $user): ?string
    {
        if ($user->role !== 'member') {
            return null;
        }

        $user->last_trained_at = self::lastTrained($user);

        // Ada latihan baru → peringatan lama tidak berlaku lagi.
        if ($user->isDirty('last_trained_at')) {
            $user->level_warned_at = null;
        }

        $current = self::rank($user->level);
        $earned = self::rank(self::earned($user));

        // 1. Naik level (atau kembali ke level semula setelah latihan lagi sejak terakhir turun).
        $trainedSinceChange = ! $user->level_dropped_at
            || ($user->last_trained_at && $user->last_trained_at >= $user->level_dropped_at->copy()->timezone('Asia/Makassar')->toDateString());

        if ($earned > $current && $trainedSinceChange) {
            $newLevel = self::byRank($earned);
            $voucher = null;

            // Voucher hanya untuk level yang BARU pertama kali dicapai.
            if ($earned > self::rank($user->level_peak)) {
                $voucher = self::createVoucher($user, $newLevel);
                $user->level_peak = $newLevel;
            }

            $user->forceFill([
                'level'           => $newLevel,
                'level_warned_at' => null,
            ])->save();

            self::notify($user, new LevelChanged('up', $newLevel, $voucher));

            return 'up';
        }

        // 2. Turun level karena lama tidak latihan.
        if ($current > 0 && ! self::hasUpcoming($user)) {
            $idle = self::idleDays($user);

            if ($idle >= self::INACTIVE_DAYS) {
                $newLevel = self::byRank($current - 1);

                $user->forceFill([
                    'level'            => $newLevel,
                    'level_dropped_at' => now(),
                    'level_warned_at'  => null,
                ])->save();

                self::notify($user, new LevelChanged('down', $newLevel));

                return 'down';
            }

            if ($idle >= self::WARNING_DAYS && ! $user->level_warned_at) {
                $user->forceFill(['level_warned_at' => now()])->save();

                self::notify($user, new LevelChanged('warning', $user->level, null, self::INACTIVE_DAYS - $idle));

                return 'warned';
            }
        }

        $user->save();

        return null;
    }

    /** Buat voucher pribadi untuk level baru. */
    public static function createVoucher(User $user, string $level): ?PromoCode
    {
        $discount = self::LEVELS[$level]['discount'] ?? 0;

        if ($discount <= 0) {
            return null;
        }

        do {
            $code = strtoupper($level) . '-' . strtoupper(Str::random(5));
        } while (PromoCode::where('code', $code)->exists());

        return PromoCode::create([
            'user_id'        => $user->id,
            'code'           => $code,
            'type'           => 'percent',
            'value'          => $discount,
            'max_discount'   => self::VOUCHER_MAX_DISCOUNT,
            'max_uses'       => 1,
            'one_per_member' => true,
            'starts_at'      => self::today(),
            'ends_at'        => now('Asia/Makassar')->addDays(self::VOUCHER_DAYS)->toDateString(),
            'is_active'      => true,
            'source'         => 'level:' . $level,
        ]);
    }

    /** Voucher milik member yang masih bisa dipakai. */
    public static function activeVouchers(User $user)
    {
        return PromoCode::where('user_id', $user->id)
            ->where('is_active', true)
            ->whereDate('ends_at', '>=', self::today())
            ->orderBy('ends_at')
            ->get()
            ->filter(fn (PromoCode $promo) => $promo->problemFor($user) === null)
            ->values();
    }

    private static function notify(User $user, LevelChanged $notification): void
    {
        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('Level email failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
        }
    }
}