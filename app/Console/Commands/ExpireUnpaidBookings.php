<?php

namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Services\MidtransService;
use App\Support\AdminNotifier;


class ExpireUnpaidBookings extends Command
{
    protected $signature = 'bookings:expire-unpaid';

    protected $description = 'Automatically expire unpaid bookings after 15 minutes';

    public function handle(MidtransService $midtrans): int
    {
        $expiredBookings = Booking::where('status', 'pending')
            ->where('payment_status', 'unpaid')
            ->where(function ($query) {
                // Booking biasa: 15 menit sejak dibuat.
                $query->where(function ($q) {
                    $q->whereNull('hold_until')
                        ->where('created_at', '<=', now()->subMinutes(15));
                })
                // Booking privat lewat chat admin: sampai batas tahan slot.
                ->orWhere('hold_until', '<=', now());
            })
            ->get();

        foreach ($expiredBookings as $booking) {
            $booking->update([
                'status' => 'cancelled',
                'payment_status' => 'expired',
            ]);
        }

        // Transaksi Midtrans yang lewat batas waktu tapi masih "pending"
        // (misalnya kabar dari Midtrans tidak sampai): tanya dulu ke Midtrans.
        // Kalau ternyata sudah dibayar → dicatat lunas, bukan expire.
        $staleTransactions = PaymentTransaction::where('transaction_status', 'pending')
            ->where('expiry_time', '<', now())
            ->get();

        foreach ($staleTransactions as $transaction) {
            try {
                $status = $midtrans->fetchStatus($transaction->order_id);
            } catch (\Throwable $e) {
                // 404 = member tidak pernah memilih metode bayar → memang kedaluwarsa.
                // Error lain (misalnya internet putus) → coba lagi menit berikutnya.
                if (str_contains($e->getMessage(), '404')) {
                    $transaction->update(['transaction_status' => 'expire']);
                }

                continue;
            }

            $result = $midtrans->applyStatus($status);

            AdminNotifier::handlePaymentResult($transaction->booking, $status, $result);
        }

        // Kabari admin: booking kedaluwarsa dan slot kembali tersedia.
        AdminNotifier::bookingsExpired($expiredBookings);

        $this->info($expiredBookings->count() . ' booking(s) expired.');

        return self::SUCCESS;
    }
}
