<?php

/*
 * Pengaturan umum FORMLAB Tennis (kontak & aturan pembatalan).
 * Ubah di sini supaya semua halaman (Panduan, My Bookings, Syarat, Refund) ikut berubah.
 */
return [

    // Nomor WhatsApp admin, format internasional tanpa "+" atau "0" di depan.
    'whatsapp' => env('FORMLAB_WHATSAPP', '6281932600755'),

    // Nomor yang ditampilkan ke member.
    'whatsapp_display' => env('FORMLAB_WHATSAPP_DISPLAY', '0819-3260-0755'),

    'email' => 'formlabtennissmd@gmail.com',

    'instagram' => 'formlabtennis',

    // Batas pembatalan / pindah jadwal: minimal sekian jam sebelum latihan dimulai.
    'cancel_hours' => 48,
    
    // Minimal peserta (yang sudah bayar) per sesi latihan.
    'min_participants' => 3,

    // Dicek sekian jam sebelum latihan dimulai (H-1).
    'min_check_hours' => 24,
    
    // Kelas privat lewat "Ambil slot & chat admin": slot ditahan selama ini (menit)
    // sebelum dilepas otomatis kalau belum dibayar.
    'private_hold_minutes' => 60,
    
    // Notifikasi push (Web Push). Buat kuncinya sekali dengan: php artisan push:vapid
    'vapid' => [
        'public_key'  => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject'     => env('VAPID_SUBJECT', 'mailto:admin@formlabtennis.store'),
    ],
];