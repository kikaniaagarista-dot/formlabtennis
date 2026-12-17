<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'booking_id',
        'user_id',
        'member_name',
        'member_email',
        'class_name',
        'schedule_label',
        'participants',
        'order_id',
        'transaction_id',
        'snap_token',
        'payment_type',
        'gross_amount',
        'transaction_status',
        'fraud_status',
        'transaction_time',
        'expiry_time',
        'paid_at',
        'raw_notification',
    ];

    protected $casts = [
        'gross_amount'     => 'decimal:2',
        'transaction_time' => 'datetime',
        'expiry_time'      => 'datetime',
        'paid_at'          => 'datetime',
        'raw_notification' => 'array',
    ];

    /**
     * Setiap transaksi baru otomatis menyimpan salinan data member & kelas,
     * supaya riwayat pembayaran tetap lengkap walaupun booking / member dihapus.
     */
    protected static function booted(): void
    {
        static::creating(function (PaymentTransaction $payment) {
            if ($payment->booking_id && ! $payment->member_name) {
                $payment->fillSnapshotFrom(Booking::with('user')->find($payment->booking_id));
            }
        });
    }

    public function fillSnapshotFrom(?Booking $booking): self
    {
        if (! $booking) {
            return $this;
        }

        $this->forceFill([
            'user_id'        => $booking->user_id,
            'member_name'    => $booking->user?->name,
            'member_email'   => $booking->user?->email,
            'class_name'     => $booking->class_name,
            'schedule_label' => trim($booking->booking_date . ' ' . substr((string) $booking->booking_time, 0, 5)),
            'participants'   => $booking->participants,
        ]);

        return $this;
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Nama member: nama di profil sekarang, kalau akunnya sudah dihapus pakai salinan. */
    public function getMemberDisplayNameAttribute(): ?string
    {
        return $this->booking?->user?->name ?? $this->user?->name ?? $this->member_name;
    }

    public function getMemberDisplayEmailAttribute(): ?string
    {
        return $this->booking?->user?->email ?? $this->user?->email ?? $this->member_email;
    }
}