<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\AdminAlert;
use App\Notifications\PaymentReceipt;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Pengirim notifikasi ke semua akun admin.
 * Kalau pengiriman gagal, booking/pembayaran TIDAK ikut gagal.
 */
class AdminNotifier
{
        /**
     * Dipanggil setiap ada hasil status dari Midtrans (webhook ATAU cek manual).
     * Karena applyStatus() hanya mengembalikan 'paid' sekali per booking,
     * notifikasi dan email tidak akan terkirim dobel.
     */
    public static function handlePaymentResult(?Booking $booking, array $status, string $result): void
    {
        if (! $booking) {
            return;
        }

        $txStatus = $status['transaction_status'] ?? '';
        $method   = $status['payment_type'] ?? null;

        if (in_array($result, ['paid', 'paid_restored'], true)) {
            self::paymentReceived($booking, $method);
            self::memberReceipt($booking, $method);

            // Beli paket 6 sesi → langsung naik ke Rally (+ voucher).
            DB::afterCommit(function () use ($booking) {
                try {
                    if ($booking->user) {
                        \App\Support\MemberLevel::sync($booking->user->fresh());
                    }
                } catch (\Throwable $e) {
                    Log::warning('Level sync failed', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
                }
            });

        } elseif ($result === 'needs_review') {
            self::needsReview($booking);
        } elseif ($result === 'updated' && in_array($txStatus, ['deny', 'cancel', 'failure'], true)) {
            self::paymentFailed($booking, match ($txStatus) {
                'deny'   => 'denied',
                'cancel' => 'cancelled',
                default  => 'failed',
            });
        }
    }

    /**
     * Email bukti bayar ke member.
     */
    public static function memberReceipt(Booking $booking, ?string $method = null): void
    {
        if (! config('admin_notifications.member_receipt', true)) {
            return;
        }

        DB::afterCommit(function () use ($booking, $method) {
            try {
                $booking->user?->notify(new PaymentReceipt($booking->fresh(), $method));
            } catch (\Throwable $e) {
                Log::warning('Member receipt email failed', [
                    'booking_id' => $booking->id,
                    'error'      => $e->getMessage(),
                ]);
            }
        });
    }
    public static function newBooking(Booking $booking): void
    {
        self::send(
            'new_booking',
            'New booking #' . $booking->id,
            self::who($booking) . ' booked ' . $booking->class_name
                . ' (' . $booking->participants . ' participant' . ($booking->participants > 1 ? 's' : '') . ')'
                . ' · ' . self::rupiah($booking->total_price) . ' · waiting for payment',
            '/admin/bookings',
        );
    }

    public static function paymentReceived(Booking $booking, ?string $method = null): void
    {
        self::send(
            'payment_paid',
            'Payment received · ' . self::rupiah($booking->total_price),
            self::who($booking) . ' paid booking #' . $booking->id . ' (' . $booking->class_name . ')'
                . ($method ? ' via ' . strtoupper($method) : '') . '. Booking confirmed.',
            '/admin/payments',
        );
    }

    public static function paymentFailed(Booking $booking, string $status): void
    {
        self::send(
            'payment_failed',
            'Payment ' . $status . ' · booking #' . $booking->id,
            self::who($booking) . '\'s payment for ' . $booking->class_name . ' was ' . $status . '.',
            '/admin/payments',
        );
    }

    public static function needsReview(Booking $booking): void
    {
        self::send(
            'needs_review',
            'Check needed · booking #' . $booking->id,
            self::who($booking) . ' paid ' . self::rupiah($booking->total_price)
                . ' after the slot was taken. Please reschedule or refund.',
            '/admin/payments',
        );
    }

    /** @param Collection<int, Booking> $bookings */
    public static function bookingsExpired(Collection $bookings): void
    {
        if ($bookings->isEmpty()) {
            return;
        }

        $ids    = $bookings->pluck('id')->map(fn ($id) => '#' . $id)->implode(', ');
        $people = $bookings->sum('participants');

        self::send(
            'booking_expired',
            $bookings->count() . ' unpaid booking(s) expired',
            'Booking ' . $ids . ' passed the 15-minute limit. '
                . $people . ' slot(s) are available again.',
            '/admin/bookings',
        );
    }

        public static function bookingCancelledByMember(Booking $booking): void
    {
        self::send(
            'booking_cancelled',
            'Booking #' . $booking->id . ' cancelled by member',
            'The member cancelled before paying. '
                . $booking->participants . ' slot(s) are available again.',
            '/admin/bookings',
        );
    }

    /** Jadwal H-1 yang peserta lunasnya masih kurang dari minimal. */
    public static function sessionBelowMinimum(\App\Models\ClassSchedule $schedule, int $paid, int $min): void
    {
        $label = ($schedule->tennisClass->name ?? 'Kelas')
            . ' · ' . $schedule->schedule_date->locale('id')->translatedFormat('D, d M Y')
            . ' ' . substr((string) $schedule->start_time, 0, 5) . ' WITA';

        self::send(
            'below_minimum',
            'Peserta kurang dari minimal',
            $label . ' baru ' . $paid . ' dari minimal ' . $min . ' peserta. Member sudah diberi tahu lewat email, silakan pindahkan jadwalnya (Reschedule di menu Bookings).',
            route('admin.bookings.index')
        );
    }

    /** Member minta dicek coach untuk tantangan. */
    public static function challengeSubmitted(\App\Models\ChallengeSubmission $submission): void
    {
        self::send(
            'challenge',
            'Minta dicek: tantangan',
            ($submission->user->name ?? 'Member') . ' minta dicek untuk "' . ($submission->challenge->title ?? 'tantangan') . '". Cek saat latihan, lalu setujui di menu Tantangan.',
            route('admin.challenges.index')
        );
    }
    
    private static function send(string $type, string $title, string $message, ?string $url): void
    {
        // Dikirim setelah transaksi database selesai, supaya tidak mengganggu proses utama.
        DB::afterCommit(function () use ($type, $title, $message, $url) {
            try {
                $admins = User::where('role', 'admin')->get();

                Notification::send($admins, new AdminAlert($type, $title, $message, $url));
            } catch (\Throwable $e) {
                Log::warning('Admin notification failed', ['error' => $e->getMessage()]);
            }

            // Email (hanya jenis penting, dan hanya kalau alamat email diisi).
            $email = config('admin_notifications.email');

            if ($email && in_array($type, config('admin_notifications.email_types', []), true)) {
                try {
                    Notification::route('mail', $email)
                        ->notify(new AdminAlert($type, $title, $message, $url));
                } catch (\Throwable $e) {
                    Log::warning('Admin email notification failed', ['error' => $e->getMessage()]);
                }
            }
        });
    }

    private static function who(Booking $booking): string
    {
        return $booking->user?->name ?? 'A member';
    }

    private static function rupiah($amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }
}
