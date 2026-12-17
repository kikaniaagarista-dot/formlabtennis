<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Member yang menunggu slot kosong di jadwal yang sedang penuh.
 */
class Waitlist extends Model
{
    protected $fillable = [
        'schedule_id',
        'user_id',
        'participants',
        'notified_at',
    ];

    protected $casts = [
        'notified_at' => 'datetime',
    ];

    public function schedule()
    {
        return $this->belongsTo(ClassSchedule::class, 'schedule_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Sisa slot sebuah jadwal (booking yang tidak dibatalkan). */
    public static function slotsLeft(ClassSchedule $schedule): int
    {
        $booked = \Illuminate\Support\Facades\DB::table('booking_schedules')
            ->join('bookings', 'booking_schedules.booking_id', '=', 'bookings.id')
            ->where('booking_schedules.schedule_id', $schedule->id)
            ->where('bookings.status', '!=', 'cancelled')
            ->sum('bookings.participants');

        return (int) $schedule->capacity - (int) $booked;
    }
}