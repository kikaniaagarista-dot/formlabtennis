<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSchedule extends Model
{
    protected $fillable = [
        'class_id',
        'location_id',
        'schedule_date',
        'start_time',
        'end_time',
        'capacity',
        'rackets',
        'note',
        'is_available',
    ];

    protected $casts = [
        'schedule_date' => 'date',
        'is_available' => 'boolean',
    ];
    /**
     * Jumlah raket yang sedang dipinjam di jadwal ini (booking yang belum dibatalkan).
     * $exceptBookingId: abaikan satu booking (dipakai saat reschedule).
     */
    public function racketsUsed(?int $exceptBookingId = null): int
    {
        return (int) \Illuminate\Support\Facades\DB::table('booking_schedules')
            ->join('bookings', 'booking_schedules.booking_id', '=', 'bookings.id')
            ->where('booking_schedules.schedule_id', $this->id)
            ->where('bookings.status', '!=', 'cancelled')
            ->when($exceptBookingId, fn ($query) => $query->where('bookings.id', '!=', $exceptBookingId))
            ->sum('bookings.rackets');
    }

    /** Sisa raket yang masih bisa dipinjam di jadwal ini. */
    public function racketsLeft(?int $exceptBookingId = null): int
    {
        return max(0, (int) $this->rackets - $this->racketsUsed($exceptBookingId));
    }
    
    public function tennisClass(): BelongsTo
    {
        return $this->belongsTo(TennisClass::class, 'class_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(TrainingLocation::class, 'location_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'schedule_id');
    }

    public function bookingsMany()
    {
        return $this->belongsToMany(
            Booking::class,
            'booking_schedules',
            'schedule_id',
            'booking_id'
        )->withTimestamps();
    }
}

