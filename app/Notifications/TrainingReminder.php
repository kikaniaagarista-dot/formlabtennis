<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\ClassSchedule;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email pengingat H-1 untuk member yang besok punya jadwal latihan.
 */
class TrainingReminder extends Notification
{
    public function __construct(
        public Booking $booking,
        public ClassSchedule $schedule,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->schedule;
        $date = $s->schedule_date->locale('id')->translatedFormat('l, d F Y');
        $time = substr((string) $s->start_time, 0, 5) . ' – ' . substr((string) $s->end_time, 0, 5) . ' WITA';

        $mail = (new MailMessage)
            ->subject('Pengingat: besok kamu latihan di FORMLAB 🎾')
            ->greeting('Halo ' . ($notifiable->name ?? 'Member') . ',')
            ->line('Ini pengingat bahwa **besok** kamu punya jadwal latihan.')
            ->line('**Kelas:** ' . $this->booking->class_name)
            ->line('**Tanggal:** ' . $date)
            ->line('**Jam:** ' . $time)
            ->line('**Lokasi:** ' . ($s->location->name ?? '-'))
            ->line('**Peserta:** ' . $this->booking->participants . ' orang')
            ->line('**Pinjam raket:** ' . (int) $this->booking->rackets)
            ;

        if ($s->note) {
            $mail->line('**Catatan:** ' . $s->note);
        }

        if ($s->location?->google_maps_link) {
            $mail->action('Buka Lokasi di Google Maps', $s->location->google_maps_link);
        }

        // Yang pinjam raket tidak perlu diingatkan bawa raket sendiri.
        $tip = $this->booking->rackets > 0
            ? 'Datang 10 menit lebih awal untuk pemanasan. Raket pinjamanmu disiapkan coach, jangan lupa bawa air minum.'
            : 'Datang 10 menit lebih awal untuk pemanasan, dan jangan lupa bawa raket serta air minum.';

        return $mail
            ->line($tip)
            ->salutation('Sampai ketemu di lapangan, FORMLAB Tennis');
    }
}