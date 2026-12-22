<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\MemberLevel;
use Illuminate\Console\Command;

/**
 * Perbarui level semua member: naik level (+ voucher), peringatan hari ke-7, turun level.
 * Dijalankan otomatis setiap hari (lihat routes/console.php).
 */
class SyncMemberLevels extends Command
{
    protected $signature = 'members:sync-levels';

    protected $description = 'Perbarui level member (naik, peringatan, turun) dan kirim voucher';

    public function handle(): int
    {
        $counts = ['up' => 0, 'down' => 0, 'warned' => 0];

        User::where('role', 'member')->chunkById(200, function ($users) use (&$counts) {
            foreach ($users as $user) {
                $result = MemberLevel::sync($user);

                if ($result) {
                    $counts[$result]++;
                }
            }
        });

        $this->info("Naik level: {$counts['up']} · Diperingatkan: {$counts['warned']} · Turun level: {$counts['down']}");

        return self::SUCCESS;
    }
}