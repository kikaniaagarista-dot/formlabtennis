<?php

namespace App\Console\Commands;

use App\Support\WebPush;
use Illuminate\Console\Command;

class GenerateVapidKeys extends Command
{
    protected $signature = 'push:vapid';

    protected $description = 'Buat sepasang kunci VAPID untuk notifikasi push (cukup sekali)';

    public function handle(): int
    {
        $keys = WebPush::generateKeys();

        $this->info('Salin 2 baris ini ke file .env (dan ke Environment Laravel Cloud):');
        $this->newLine();
        $this->line('VAPID_PUBLIC_KEY=' . $keys['public']);
        $this->line('VAPID_PRIVATE_KEY=' . $keys['private']);
        $this->newLine();
        $this->warn('VAPID_PRIVATE_KEY itu rahasia: jangan dibagikan dan jangan di-commit ke git.');
        $this->warn('Jangan buat kunci baru setelah dipakai, karena semua langganan lama akan berhenti.');

        return self::SUCCESS;
    }
}