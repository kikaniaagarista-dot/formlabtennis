<?php

namespace App\Notifications;

use App\Models\PromoCode;
use App\Support\MemberLevel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke member: naik level (+ voucher), peringatan hari ke-7, atau turun level.
 */
class LevelChanged extends Notification
{
    public function __construct(
        public string $type,               // up | warning | down
        public string $level,
        public ?PromoCode $voucher = null,
        public ?int $daysLeft = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $info = MemberLevel::info($this->level);
        $name = $info['icon'] . ' ' . $info['label'];
        $mail = (new MailMessage)->greeting('Halo ' . $notifiable->name . '!');

        if ($this->type === 'up') {
            $mail->subject('[FORMLAB] Selamat, kamu naik ke level ' . $info['label'] . '!')
                ->line('Kerja kerasmu di lapangan terbayar. Levelmu sekarang **' . $name . '**.');

            if ($this->voucher) {
                $mail->line('Sebagai hadiah, ini **voucher diskon ' . $this->voucher->value . '%** khusus untukmu:')
                    ->line('# ' . $this->voucher->code)
                    ->line('Maks. potongan Rp' . number_format((int) $this->voucher->max_discount, 0, ',', '.')
                        . ' · sekali pakai · berlaku sampai ' . $this->voucher->ends_at->translatedFormat('d F Y') . '.')
                    ->line('Masukkan kodenya di kolom **Kode promo** saat booking.');
            }

            return $mail->action('Booking Latihan Berikutnya', url('/classes'))
                ->line('Terus latihan untuk naik ke level berikutnya!');
        }

        if ($this->type === 'warning') {
            return $mail->subject('[FORMLAB] ' . $this->daysLeft . ' hari lagi level ' . $info['label'] . '-mu turun')
                ->line('Kamu belum latihan selama ' . MemberLevel::WARNING_DAYS . ' hari.')
                ->line('Kalau dalam **' . $this->daysLeft . ' hari** belum ada latihan atau booking baru, level **' . $name . '** akan turun satu tingkat.')
                ->action('Booking Sekarang', url('/classes'))
                ->line('Cukup booking 1 jadwal untuk menjaga levelmu.');
        }

        return $mail->subject('[FORMLAB] Levelmu turun ke ' . $info['label'])
            ->line('Karena tidak ada latihan selama ' . MemberLevel::INACTIVE_DAYS . ' hari, levelmu turun menjadi **' . $name . '**.')
            ->line('Tenang, cukup latihan lagi 1x dan levelmu kembali sesuai jumlah sesi yang sudah kamu jalani.')
            ->action('Booking Latihan', url('/classes'));
    }
}