<?php

namespace App\Console\Commands;

use App\Models\ClassSchedule;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DeletePastSchedules extends Command
{
    protected $signature = 'schedules:delete-past';

    protected $description = 'Hapus jadwal yang sudah selesai lebih dari 3 jam dan tidak dipakai booking aktif';

    /** Berapa jam setelah jadwal selesai baru dihapus. */
    public const HOURS_AFTER_END = 3;

    public function handle(): int
    {
        $tz = 'Asia/Makassar';
        $cutoff = now($tz)->subHours(self::HOURS_AFTER_END);

        // Calon: jadwal sampai tanggal batas, lalu dicek jam selesainya satu per satu.
        $candidates = ClassSchedule::whereDate('schedule_date', '<=', $cutoff->toDateString())->get();

        $deleted = 0;
        $kept = 0;

        foreach ($candidates as $schedule) {
            $endsAt = Carbon::parse(
                $schedule->schedule_date->format('Y-m-d') . ' ' . substr((string) $schedule->end_time, 0, 5),
                $tz
            );

            if ($endsAt->greaterThan($cutoff)) {
                continue; // belum 3 jam sejak selesai
            }

            // Jadwal yang dipakai booking aktif disimpan sebagai riwayat (bukti bayar, laporan).
            $hasActiveBooking = $schedule->bookingsMany()->where('bookings.status', '!=', 'cancelled')->exists()
                || $schedule->bookings()->where('status', '!=', 'cancelled')->exists();

            if ($hasActiveBooking) {
                $kept++;

                continue;
            }

            DB::transaction(function () use ($schedule) {
                DB::table('booking_schedules')->where('schedule_id', $schedule->id)->delete();
                $schedule->delete();
            });

            $deleted++;
        }

        $this->info("{$deleted} jadwal lewat dihapus · {$kept} disimpan karena punya booking.");

        return self::SUCCESS;
    }
}