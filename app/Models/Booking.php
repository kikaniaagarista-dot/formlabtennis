<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Booking extends Model
{
    protected $fillable = [
        'user_id',
        'class_name',
        'booking_date',
        'booking_time',
        'status',
        'total_price',
        'promo_code',
        'discount_amount',
        'payment_status',
        'payment_method',
        'membership_package',
        'total_sessions',
        'used_sessions',
        'participants',
        'rackets',
        'schedule_id',
        'payment_proof',
        'payment_submitted_at',
        'payment_verified_at',
        'payment_rejection_reason',
        'hold_until',
    ];

    protected $casts = [
        'hold_until' => 'datetime',
    ];

    /**
     * Batas akhir pembayaran booking ini.
     * Booking privat lewat chat admin ditahan sampai hold_until,
     * booking biasa tetap 15 menit sejak dibuat.
     */
    public function paymentDeadline(): \Illuminate\Support\Carbon
    {
        return $this->hold_until
            ?? $this->created_at->copy()->addMinutes(\App\Services\MidtransService::PAYMENT_WINDOW_MINUTES);
    }

    /** Booking privat yang slotnya sedang ditahan sambil chat admin. */
    public function isHeldForAdmin(): bool
    {
        return $this->hold_until !== null
            && $this->status === 'pending'
            && $this->payment_status === 'unpaid';
    }

    public function schedule()
    {
        return $this->belongsTo(ClassSchedule::class, 'schedule_id');
    }

    public function schedules()
    {
        return $this->belongsToMany(
            ClassSchedule::class,
            'booking_schedules',
            'booking_id',
            'schedule_id'
        )->withTimestamps();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

        public function paymentTransactions()
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function latestPaymentTransaction()
    {
        return $this->hasOne(PaymentTransaction::class)->latestOfMany();
    }
}
