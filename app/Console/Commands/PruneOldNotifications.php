<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneOldNotifications extends Command
{
    protected $signature = 'notifications:prune {--days=3}';

    protected $description = 'Hapus notifikasi admin (lonceng) yang umurnya lebih dari 3 hari';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        // Hanya tabel notifications (lonceng di panel admin).
        // Email yang sudah terkirim, booking, dan pembayaran TIDAK tersentuh.
        $deleted = DB::table('notifications')
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info("{$deleted} notifikasi lama dihapus.");

        return self::SUCCESS;
    }
}