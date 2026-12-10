<?php

namespace App\Console\Commands;

use App\Models\ClassSchedule;
use App\Notifications\TrainingReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RemindTomorrowTraining extends Command
{
    protected $signature = 'bookings:remind-tomorrow';

    protected $description = 'Kirim email pengingat H-1 ke member yang besok punya jadwal latihan';

    public function handle(): int
    {
        $tomorrow = now('Asia/Makassar')->addDay()->toDateString();

        // Jadwal besok + booking yang sudah lunas & aktif.
        $schedules = ClassSchedule::with(['location', 'bookingsMany' => function ($query) {
                $query->where('bookings.status', 'confirmed')
                    ->where('bookings.payment_status', 'paid')
                    ->with('user');
            }])
            ->whereDate('schedule_date', $tomorrow)
            ->get();

        $sent = 0;

        foreach ($schedules as $schedule) {
            foreach ($schedule->bookingsMany as $booking) {
                if (! $booking->user?->email) {
                    continue;
                }

                // Penanda supaya satu jadwal tidak dikirim dua kali (berlaku 2 hari).
                $key = 'reminder-sent:' . $booking->id . ':' . $schedule->id;

                if (! Cache::add($key, true, now()->addDays(2))) {
                    continue;
                }

                try {
                    $booking->user->notify(new TrainingReminder($booking, $schedule));
                    $sent++;
                } catch (\Throwable $e) {
                    Cache::forget($key);

                    Log::warning('Email pengingat H-1 gagal dikirim', [
                        'booking_id' => $booking->id,
                        'error'      => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->info($sent . ' email pengingat terkirim.');

        return self::SUCCESS;
    }
}