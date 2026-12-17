<?php

namespace App\Console\Commands;

use App\Models\Waitlist;
use App\Notifications\WaitlistSlotOpen;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class NotifyWaitlist extends Command
{
    protected $signature = 'waitlist:notify';

    protected $description = 'Kirim email ke member daftar tunggu kalau jadwal yang ditunggu punya slot kosong';

    public function handle(): int
    {
        $today = now('Asia/Makassar')->toDateString();

        // Jadwal lewat tidak perlu ditunggu lagi.
        Waitlist::whereHas('schedule', fn ($q) => $q->whereDate('schedule_date', '<', $today))->delete();

        $entries = Waitlist::with(['user', 'schedule.location', 'schedule.tennisClass'])
            ->whereNull('notified_at')
            ->oldest()
            ->get()
            ->groupBy('schedule_id');

        $sent = 0;

        foreach ($entries as $waiting) {
            $schedule = $waiting->first()->schedule;

            if (! $schedule || ! $schedule->is_available) {
                continue;
            }

            $left = Waitlist::slotsLeft($schedule);

            foreach ($waiting as $entry) {
                if ($left < $entry->participants || ! $entry->user?->email) {
                    continue;
                }

                try {
                    $entry->user->notify(new WaitlistSlotOpen($schedule, $left));
                    $entry->update(['notified_at' => now()]);
                    $sent++;
                } catch (\Throwable $e) {
                    Log::warning('Email daftar tunggu gagal dikirim', ['waitlist_id' => $entry->id, 'error' => $e->getMessage()]);
                }
            }
        }

        $this->info($sent . ' email daftar tunggu terkirim.');

        return self::SUCCESS;
    }
}
