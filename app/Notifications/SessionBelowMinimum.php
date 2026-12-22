<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Support\Contact;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke member: sesi belum memenuhi minimal peserta, jadi akan dipindah gratis.
 */
class SessionBelowMinimum extends Notification
{
    public function __construct(
        public Booking $booking,
        public ClassSchedule $schedule,
        public int $min,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $when = $this->schedule->schedule_date->locale('id')->translatedFormat('l, d F Y')
            . ' · ' . substr((string) $this->schedule->start_time, 0, 5) . '–' . substr((string) $this->schedule->end_time, 0, 5) . ' WITA'
            . ' · ' . ($this->schedule->location->name ?? '-');

        $wa = Contact::whatsappUrl('Halo Admin FORMLAB, saya mau pilih jadwal pengganti untuk booking #' . $this->booking->id);

        return (new MailMessage)
            ->subject('Sesi latihan FORMLAB kamu akan dipindah')
            ->greeting('Halo ' . ($notifiable->name ?? 'Member') . ',')
            ->line('Sesi latihan untuk booking **#' . $this->booking->id . ' (' . $this->booking->class_name . ')** belum memenuhi minimal **' . $this->min . ' peserta**:')
            ->line('📅 ' . $when)
            ->line('Supaya latihan tetap maksimal, sesi ini akan kami **pindahkan ke jadwal lain tanpa biaya**. Admin akan menghubungimu lewat WhatsApp, atau kamu bisa langsung chat admin untuk memilih jadwal pengganti.')
            ->action('Chat Admin di WhatsApp', $wa)
            ->line('Pembayaranmu tetap berlaku. Terima kasih atas pengertiannya.')
            ->salutation('Salam, FORMLAB Tennis');
    }
}