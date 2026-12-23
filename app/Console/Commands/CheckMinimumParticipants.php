<?php

namespace App\Console\Commands;

use App\Models\ClassSchedule;
use App\Notifications\SessionBelowMinimum;
use App\Support\AdminNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Aturan minimal peserta:
 * H-1 (24 jam sebelum latihan), kalau peserta yang sudah bayar masih kurang dari minimal,
 * admin dapat notifikasi dan member dapat email bahwa sesinya akan dipindah gratis.
 */
class CheckMinimumParticipants extends Command
{
    protected $signature = 'schedules:check-minimum';

    protected $description = 'Cek jadwal H-1 yang pesertanya belum memenuhi minimal';

    public function handle(): int
    {
        $min   = (int) config('formlab.min_participants', 3);
        $hours = (int) config('formlab.min_check_hours', 24);

        $now   = now('Asia/Makassar');
        $limit = $now->copy()->addHours($hours);

        $schedules = ClassSchedule::with(['tennisClass', 'location', 'bookingsMany' => function ($query) {
                $query->where('bookings.status', 'confirmed')
                    ->where('bookings.payment_status', 'paid')
                    ->with('user');
            }])
            // Kelas privat tidak punya minimal peserta.
            ->whereHas('tennisClass', fn ($query) => $query->where('type', '!=', 'private'))
            ->whereDate('schedule_date', '>=', $now->toDateString())
            ->whereDate('schedule_date', '<=', $limit->toDateString())
            ->get();

        $flagged = 0;

        foreach ($schedules as $schedule) {
            $start = self::startOf($schedule);

            // Hanya jadwal yang mulainya antara sekarang dan 24 jam ke depan.
            if ($start->lte($now) || $start->gt($limit)) {
                continue;
            }

            $paid = (int) $schedule->bookingsMany->sum('participants');

            // Belum ada yang bayar, atau sudah cukup: tidak perlu apa-apa.
            if ($paid === 0 || $paid >= $min) {
                continue;
            }

            // Penanda supaya satu jadwal hanya diproses sekali (berlaku 3 hari).
            if (! Cache::add('min-check:' . $schedule->id, true, now()->addDays(3))) {
                continue;
            }

            AdminNotifier::sessionBelowMinimum($schedule, $paid, $min);

            foreach ($schedule->bookingsMany as $booking) {
                if (! $booking->user?->email) {
                    continue;
                }

                try {
                    $booking->user->notify(new SessionBelowMinimum($booking, $schedule, $min));
                } catch (\Throwable $e) {
                    Log::warning('Email kurang peserta gagal dikirim', [
                        'booking_id' => $booking->id,
                        'error'      => $e->getMessage(),
                    ]);
                }
            }

            $flagged++;
        }

        $this->info($flagged . ' jadwal kurang peserta.');

        return self::SUCCESS;
    }

    /** Waktu mulai latihan (WITA). */
    public static function startOf(ClassSchedule $schedule): Carbon
    {
        return Carbon::parse(
            $schedule->schedule_date->toDateString() . ' ' . substr((string) $schedule->start_time, 0, 5),
            'Asia/Makassar'
        );
    }
}