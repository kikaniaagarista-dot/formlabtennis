<?php

namespace App\Console\Commands;

use App\Models\PaymentTransaction;
use Illuminate\Console\Command;

class PruneFailedPayments extends Command
{
    protected $signature = 'payments:prune-failed';

    protected $description = 'Hapus transaksi yang tidak pernah dibayar, 72 jam setelah kedaluwarsa / gagal';

    public function handle(): int
    {
        // Batas waktu: 72 jam setelah status terakhirnya berubah (updated_at).
        $limit = now()->subHours(72);

        $deleted = PaymentTransaction::query()
            // Transaksi yang SUDAH DIBAYAR tidak pernah dihapus (laporan keuangan).
            ->whereNull('paid_at')
            ->where('updated_at', '<', $limit)
            ->where(function ($q) {
                // 1. Midtrans sudah menyatakan kedaluwarsa / gagal → pasti tidak ada uang masuk.
                $q->whereIn('transaction_status', ['expire', 'cancel', 'deny', 'failure'])
                    // 2. Bookingnya sudah dihapus.
                    ->orWhereNull('booking_id');
            })
            ->delete();

        $this->info("{$deleted} transaksi gagal/kedaluwarsa dihapus.");

        return self::SUCCESS;
    }
}