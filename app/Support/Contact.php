<?php

namespace App\Support;

/**
 * Link kontak admin FORMLAB (WhatsApp).
 */
class Contact
{
    /** Link WhatsApp ke admin, bisa dengan pesan yang sudah terisi. */
    public static function whatsappUrl(string $message = ''): string
    {
        $url = 'https://wa.me/' . config('formlab.whatsapp');

        return $message === '' ? $url : $url . '?text=' . rawurlencode($message);
    }
}