<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\Waitlist;
use Illuminate\Http\Request;

/**
 * Member masuk / keluar daftar tunggu jadwal yang penuh.
 */
class WaitlistController extends Controller
{
    public function join(Request $request, ClassSchedule $schedule)
    {
        $data = $request->validate([
            'participants' => 'required|integer|min:1|max:' . max(1, (int) $schedule->capacity),
        ]);

        if (! $schedule->is_available || $schedule->schedule_date->toDateString() < now('Asia/Makassar')->toDateString()) {
            return response()->json(['message' => 'Jadwal ini sudah tidak tersedia.'], 422);
        }

        if (Waitlist::slotsLeft($schedule) >= $data['participants']) {
            return response()->json(['message' => 'Slotnya sudah tersedia, langsung pilih jadwal ini saja.'], 422);
        }

        Waitlist::updateOrCreate(
            ['schedule_id' => $schedule->id, 'user_id' => $request->user()->id],
            ['participants' => $data['participants'], 'notified_at' => null],
        );

        return response()->json([
            'message' => 'Kamu masuk daftar tunggu. Kami kirim email begitu ada slot kosong.',
        ]);
    }

    public function leave(Request $request, ClassSchedule $schedule)
    {
        Waitlist::where('schedule_id', $schedule->id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json(['message' => 'Kamu keluar dari daftar tunggu.']);
    }
}