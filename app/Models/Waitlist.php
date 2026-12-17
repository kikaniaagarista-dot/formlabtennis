<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Daftar tunggu jadwal yang penuh.
 *
 * Aturan:
 * - Antre urut: yang duluan daftar, duluan dapat giliran.
 * - Saat ada slot kosong, slot DITAHAN untuk yang dapat giliran selama HOLD_MINUTES.
 *   Kalau tidak booking dalam waktu itu, giliran pindah ke antrean berikutnya.
 * - Daftar tunggu ditutup CLOSE_HOURS_BEFORE jam sebelum jadwal mulai.
 */
class Waitlist extends Model
{
    public const HOLD_MINUTES = 15;

    public const CLOSE_HOURS_BEFORE = 24;

    private const TZ = 'Asia/Makassar';

    protected $fillable = [
        'schedule_id',
        'user_id',
        'participants',
        'notified_at',
        'hold_until',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
        'hold_until'  => 'datetime',
    ];

    public function schedule()
    {
        return $this->belongsTo(ClassSchedule::class, 'schedule_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /* ---------------- Status satu antrean ---------------- */

    /** Sedang dapat giliran (slot ditahan untuknya)? */
    public function isOffered(): bool
    {
        return $this->hold_until !== null && $this->hold_until->isFuture();
    }

    /** Posisi di antrean (1 = paling depan). 0 kalau sedang dapat giliran. */
    public function position(): int
    {
        if ($this->isOffered()) {
            return 0;
        }

        return static::where('schedule_id', $this->schedule_id)
            ->whereNull('hold_until')
            ->where('id', '<', $this->id)
            ->count() + 1;
    }

    /* ---------------- Waktu jadwal ---------------- */

    public static function startsAt(ClassSchedule $schedule): Carbon
    {
        return Carbon::parse(
            $schedule->schedule_date->format('Y-m-d') . ' ' . substr((string) $schedule->start_time, 0, 5),
            self::TZ
        );
    }

    /** Kapan daftar tunggu jadwal ini ditutup (H-1). */
    public static function closesAt(ClassSchedule $schedule): Carbon
    {
        return static::startsAt($schedule)->subHours(self::CLOSE_HOURS_BEFORE);
    }

    public static function isClosed(ClassSchedule $schedule): bool
    {
        return now(self::TZ)->greaterThanOrEqualTo(static::closesAt($schedule));
    }

    /* ---------------- Hitungan slot ---------------- */

    /** Peserta yang sudah booking (tidak dibatalkan). */
    public static function booked(ClassSchedule $schedule): int
    {
        return (int) DB::table('booking_schedules')
            ->join('bookings', 'booking_schedules.booking_id', '=', 'bookings.id')
            ->where('booking_schedules.schedule_id', $schedule->id)
            ->where('bookings.status', '!=', 'cancelled')
            ->sum('bookings.participants');
    }

    /**
     * Slot yang sedang ditahan untuk antrean, per jadwal: [schedule_id => peserta].
     * Slot milik $exceptUserId tidak dihitung (slot itu memang untuk dia).
     */
    public static function heldMap(iterable $scheduleIds, ?int $exceptUserId = null): array
    {
        return static::whereIn('schedule_id', collect($scheduleIds)->all())
            ->where('hold_until', '>', now())
            ->when($exceptUserId, fn ($q) => $q->where('user_id', '!=', $exceptUserId))
            ->groupBy('schedule_id')
            ->selectRaw('schedule_id, SUM(participants) as held')
            ->pluck('held', 'schedule_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** Sisa slot yang bisa diambil $userId (null = sisa yang benar-benar bebas). */
    public static function slotsLeft(ClassSchedule $schedule, ?int $userId = null): int
    {
        $held = static::heldMap([$schedule->id], $userId)[$schedule->id] ?? 0;

        return (int) $schedule->capacity - static::booked($schedule) - $held;
    }

    /** Jumlah orang yang menunggu per jadwal: [schedule_id => jumlah]. */
    public static function countMap(iterable $scheduleIds): array
    {
        return static::whereIn('schedule_id', collect($scheduleIds)->all())
            ->groupBy('schedule_id')
            ->selectRaw('schedule_id, COUNT(*) as total')
            ->pluck('total', 'schedule_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }
}