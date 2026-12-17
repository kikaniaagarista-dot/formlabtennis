<?php

namespace App\Notifications;

use App\Models\ClassSchedule;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke member di daftar tunggu: ada slot kosong di jadwal yang ditunggu.
 */
class WaitlistSlotOpen extends Notification
{
    public function __construct(
        public ClassSchedule $schedule,
        public int $slotsLeft,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->schedule;

        return (new MailMessage)
            ->subject('Ada slot kosong di jadwal yang kamu tunggu 🎾')
            ->greeting('Halo ' . ($notifiable->name ?? 'Member') . ',')
            ->line('Kabar baik! Jadwal yang kamu tunggu sekarang punya **' . $this->slotsLeft . ' slot kosong**:')
            ->line('**Kelas:** ' . ($s->tennisClass->name ?? '-'))
            ->line('**Tanggal:** ' . $s->schedule_date->locale('id')->translatedFormat('l, d F Y'))
            ->line('**Jam:** ' . substr((string) $s->start_time, 0, 5) . ' – ' . substr((string) $s->end_time, 0, 5) . ' WITA')
            ->line('**Lokasi:** ' . ($s->location->name ?? '-'))
            ->action('Booking Sekarang', route('member.booking.create', $s->class_id))
            ->line('Slot diberikan ke siapa yang booking dan bayar duluan, jadi jangan tunggu terlalu lama ya.')
            ->salutation('Salam, FORMLAB Tennis');
    }
}