<?php

namespace App\Notifications;

use App\Models\ClassSchedule;
use Carbon\Carbon;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke member di daftar tunggu: giliranmu! Slot ditahan sebentar untukmu.
 */
class WaitlistSlotOpen extends Notification
{
    public function __construct(
        public ClassSchedule $schedule,
        public Carbon $holdUntil,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->schedule;
        $deadline = $this->holdUntil->copy()->timezone('Asia/Makassar')->format('H:i');

        return (new MailMessage)
            ->subject('Giliranmu! Slot jadwal yang kamu tunggu sudah tersedia 🎾')
            ->greeting('Halo ' . ($notifiable->name ?? 'Member') . ',')
            ->line('Kabar baik! Ada slot kosong di jadwal yang kamu tunggu, dan **slot itu kami tahan khusus untukmu sampai jam ' . $deadline . ' WITA**.')
            ->line('**Kelas:** ' . ($s->tennisClass->name ?? '-'))
            ->line('**Tanggal:** ' . $s->schedule_date->locale('id')->translatedFormat('l, d F Y'))
            ->line('**Jam:** ' . substr((string) $s->start_time, 0, 5) . ' – ' . substr((string) $s->end_time, 0, 5) . ' WITA')
            ->line('**Lokasi:** ' . ($s->location->name ?? '-'))
            ->action('Booking Sekarang', route('member.booking.create', $s->class_id))
            ->line('Kalau sampai jam ' . $deadline . ' WITA belum booking, slot akan diberikan ke antrean berikutnya.')
            ->salutation('Salam, FORMLAB Tennis');
    }
}