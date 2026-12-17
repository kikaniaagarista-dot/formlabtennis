<?php

namespace App\Console\Commands;

use App\Models\Waitlist;
use App\Notifications\WaitlistEnded;
use App\Notifications\WaitlistSlotOpen;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Menjalankan antrean daftar tunggu (dijalankan tiap menit):
 * 1. Tutup daftar tunggu jadwal yang sudah H-1 → kirim email "maaf".
 * 2. Giliran yang habis (lewat 15 menit tanpa booking) → keluar + email.
 * 3. Ada slot kosong → beri giliran ke antrean terdepan, tahan slot 15 menit + email.
 */
class NotifyWaitlist extends Command
{
    protected $signature = 'waitlist:notify';

    protected $description = 'Jalankan antrean daftar tunggu (giliran 15 menit, tutup H-1)';

    public function handle(): int
    {
        $entries = Waitlist::with(['user', 'schedule.location', 'schedule.tennisClass'])
            ->orderBy('id')
            ->get();

        $offered = $closed = $expired = 0;

        // 1 & 2: tutup H-1 dan giliran yang habis.
        foreach ($entries as $entry) {
            $schedule = $entry->schedule;

            if (! $schedule || ! $schedule->is_available || Waitlist::isClosed($schedule)) {
                $schedule && $this->tell($entry, new WaitlistEnded($schedule, 'closed'));
                $entry->delete();
                $closed++;

                continue;
            }

            if ($entry->hold_until && $entry->hold_until->isPast()) {
                $this->tell($entry, new WaitlistEnded($schedule, 'expired'));
                $entry->delete();
                $expired++;
            }
        }

        // 3: beri giliran ke antrean terdepan yang muat.
        $waiting = Waitlist::with(['user', 'schedule.location', 'schedule.tennisClass'])
            ->whereNull('hold_until')
            ->orderBy('id')
            ->get()
            ->groupBy('schedule_id');

        foreach ($waiting as $queue) {
            $schedule = $queue->first()->schedule;
            $free = Waitlist::slotsLeft($schedule);

            foreach ($queue as $entry) {
                if ($free <= 0) {
                    break;
                }

                if ($entry->participants > $free) {
                    continue; // butuh lebih banyak slot, lewati dulu
                }

                $holdUntil = now()->addMinutes(Waitlist::HOLD_MINUTES);

                $entry->update(['hold_until' => $holdUntil, 'notified_at' => now()]);
                $this->tell($entry, new WaitlistSlotOpen($schedule, $holdUntil));

                $free -= $entry->participants;
                $offered++;
            }
        }

        $this->info("Giliran baru: {$offered} · Ditutup H-1: {$closed} · Giliran habis: {$expired}");

        return self::SUCCESS;
    }

    private function tell(Waitlist $entry, $notification): void
    {
        if (! $entry->user?->email) {
            return;
        }

        try {
            $entry->user->notify($notification);
        } catch (\Throwable $e) {
            Log::warning('Email daftar tunggu gagal dikirim', ['waitlist_id' => $entry->id, 'error' => $e->getMessage()]);
        }
    }
}