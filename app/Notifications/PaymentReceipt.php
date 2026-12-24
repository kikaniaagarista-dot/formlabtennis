<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email bukti pembayaran untuk member setelah pembayaran berhasil.
 */
class PaymentReceipt extends Notification
{
    public function __construct(
        public Booking $booking,
        public ?string $method = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;

        $mail = (new MailMessage)
            ->subject('[FORMLAB] Booking #' . $b->id . ' confirmed · payment received')
            ->greeting('Hi ' . ($notifiable->name ?? 'there') . ',')
            ->line('Thank you! Your payment has been received and your booking is confirmed.')
            ->line('**Booking:** #' . $b->id)
            ->line('**Class:** ' . $b->class_name)
            ->line('**Schedule:** ' . $b->booking_date . ' at ' . substr((string) $b->booking_time, 0, 5));

        if ($b->total_sessions > 1) {
            $mail->line('**Sessions:** ' . $b->total_sessions);
        }

        return $mail
            ->line('**Participants:** ' . $b->participants)
            ->line('**Rackets Borrowed:** ' . (int) $b->rackets)
            ->line('**Amount paid:** Rp' . number_format((float) $b->total_price, 0, ',', '.')
                . ($this->method ? ' via ' . strtoupper($this->method) : ''))
            ->action('View My Booking', url('/bookings/' . $b->id . '/payment'))
            ->line('See you on court! 🎾');
    }
}