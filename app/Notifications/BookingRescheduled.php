<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke member saat admin memindahkan jadwal latihannya.
 */
class BookingRescheduled extends Notification
{
    /**
     * @param  array<int, array{from: \App\Models\ClassSchedule, to: \App\Models\ClassSchedule}>  $changes
     */
    public function __construct(
        public Booking $booking,
        public array $changes,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Jadwal latihan FORMLAB kamu dipindah')
            ->greeting('Halo ' . ($notifiable->name ?? 'Member') . ',')
            ->line('Admin FORMLAB memindahkan jadwal latihan untuk booking **#' . $this->booking->id
                . ' (' . $this->booking->class_name . ')**. Berikut perubahannya:');

        foreach ($this->changes as $change) {
            $mail->line('❌ ' . $this->describe($change['from']) . '  
✅ **' . $this->describe($change['to']) . '**');
        }

        return $mail
            ->action('Lihat My Bookings', route('member.bookings.index'))
            ->line('Pembayaranmu tetap berlaku, tidak ada biaya tambahan. Kalau jadwal baru tidak cocok, balas email ini atau hubungi admin.')
            ->salutation('Salam, FORMLAB Tennis');
    }

    private function describe($schedule): string
    {
        return $schedule->schedule_date->locale('id')->translatedFormat('l, d F Y')
            . ' · ' . substr((string) $schedule->start_time, 0, 5) . '–' . substr((string) $schedule->end_time, 0, 5) . ' WITA'
            . ' · ' . ($schedule->location->name ?? '-');
    }
}