<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Tur panduan untuk member baru + halaman Panduan.
 */
class TourController extends Controller
{
    /** Nama tur yang tersedia (satu per halaman). */
    public const TOURS = ['dashboard', 'classes', 'booking'];

    /** Halaman Panduan & Bantuan. */
    public function guide()
    {
        return view('member.guide');
    }

    /** Dipanggil saat member menyelesaikan / melewati tur → tidak muncul otomatis lagi. */
    public function done(Request $request, string $tour)
    {
        $user = $request->user();
        $done = $user->tours_done ?? [];

        if (! in_array($tour, $done, true)) {
            $done[] = $tour;
            $user->forceFill(['tours_done' => $done])->save();
        }

        return response()->json(['ok' => true]);
    }
}