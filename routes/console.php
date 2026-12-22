<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batalkan booking yang tidak dibayar dalam 15 menit (dicek tiap menit).
Schedule::command('bookings:expire-unpaid')->everyMinute();

// Jadwal yang sudah selesai > 3 jam dihapus otomatis (dicek tiap 15 menit).
Schedule::command('schedules:delete-past')->everyFifteenMinutes()->withoutOverlapping();

// Hapus notifikasi lonceng admin yang umurnya lebih dari 3 hari (dicek tiap jam).
Schedule::command('notifications:prune')->hourly();

// Hapus transaksi yang tidak pernah dibayar, 72 jam setelah kedaluwarsa / gagal (dicek tiap jam).
Schedule::command('payments:prune-failed')->hourly();

// Email pengingat H-1 ke member yang besok latihan (tiap hari jam 18:00 WITA).
Schedule::command('bookings:remind-tomorrow')
    ->dailyAt('18:00')
    ->timezone('Asia/Makassar');

// Kabari member daftar tunggu kalau ada slot kosong (dicek tiap menit).
Schedule::command('waitlist:notify')->everyMinute()->withoutOverlapping();

// Level member: naik level (+ voucher), peringatan hari ke-7, turun level (tiap hari jam 07:00 WITA).
Schedule::command('members:sync-levels')
    ->dailyAt('07:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Minimal peserta: H-1 cek jadwal yang peserta lunasnya kurang dari 3 (dicek tiap 15 menit).
Schedule::command('schedules:check-minimum')->everyFifteenMinutes()->withoutOverlapping();