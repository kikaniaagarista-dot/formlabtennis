<?php

namespace App\Notifications;

use App\Models\ChallengeSubmission;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email ke member: tantangan disetujui (dapat voucher) atau ditolak.
 */
class ChallengeResult extends Notification
{
    public function __construct(public ChallengeSubmission $submission)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $challenge = $this->submission->challenge;
        $mail = (new MailMessage)->greeting('Halo ' . ($notifiable->name ?? 'Member') . ',');

        if ($this->submission->status === 'approved') {
            $promo = $this->submission->promoCode;

            return $mail
                ->subject('🏆 Tantangan selesai! Ini voucher kamu')
                ->line('Selamat, tantangan **' . $challenge->title . '** sudah disetujui coach.')
                ->line('Hadiahmu: **' . $challenge->rewardLabel() . '**')
                ->line('Kode voucher: **' . ($promo->code ?? '-') . '** (berlaku sampai ' . ($promo?->ends_at?->locale('id')->translatedFormat('d F Y') ?? '-') . ', 1x pakai).')
                ->action('Pakai di booking berikutnya', route('member.classes'))
                ->line('Voucher juga muncul otomatis di halaman booking.')
                ->salutation('Salam, FORMLAB Tennis');
        }

        return $mail
            ->subject('Tantangan belum lolos, coba lagi ya')
            ->line('Tantangan **' . $challenge->title . '** belum bisa disetujui.')
            ->line('Catatan coach: ' . ($this->submission->admin_note ?: '-'))
            ->action('Minta dicek lagi', route('member.challenges'))
            ->line('Semangat, coba lagi ya!')
            ->salutation('Salam, FORMLAB Tennis');
    }
}