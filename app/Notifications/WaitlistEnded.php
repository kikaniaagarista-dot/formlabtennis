<?php

namespace App\Notifications;

use App\Models\ClassSchedule;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email saat daftar tunggu berakhir tanpa slot:
 * - 'closed'  → daftar tunggu ditutup H-1 dan tidak ada slot kosong.
 * - 'expired' → giliran 15 menit habis tanpa booking.
 */
class WaitlistEnded extends Notification
{
    public function __construct(
        public ClassSchedule $schedule,
        public string $reason,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->schedule;
        $when = $s->schedule_date->locale('id')->translatedFormat('l, d F Y')
            . ' · ' . substr((string) $s->start_time, 0, 5) . ' WITA';

        $mail = (new MailMessage)->greeting('Halo ' . ($notifiable->name ?? 'Member') . ',');

        if ($this->reason === 'expired') {
            $mail->subject('Giliran daftar tunggu kamu sudah habis')
                ->line('Waktu giliranmu untuk jadwal **' . ($s->tennisClass->name ?? '-') . ' (' . $when . ')** sudah habis, jadi slotnya kami berikan ke antrean berikutnya.');
        } else {
            $mail->subject('Maaf, belum ada slot kosong untuk jadwal yang kamu tunggu')
                ->line('Sampai H-1, belum ada slot kosong untuk jadwal **' . ($s->tennisClass->name ?? '-') . ' (' . $when . ')**. Daftar tunggu jadwal ini sudah ditutup.');
        }

        return $mail
            ->line('Masih banyak jadwal lain yang bisa kamu pilih.')
            ->action('Lihat Jadwal Lain', route('member.classes'))
            ->salutation('Salam, FORMLAB Tennis');
    }
}
