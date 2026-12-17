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

        if (! $schedule->is_available || Waitlist::isClosed($schedule)) {
            return response()->json(['message' => 'Daftar tunggu jadwal ini sudah ditutup (H-1).'], 422);
        }

        if (Waitlist::slotsLeft($schedule, $request->user()->id) >= $data['participants']) {
            return response()->json(['message' => 'Slotnya sudah tersedia, langsung pilih jadwal ini saja.'], 422);
        }

        $entry = Waitlist::firstOrCreate(
            ['schedule_id' => $schedule->id, 'user_id' => $request->user()->id],
            ['participants' => $data['participants']],
        );

        return response()->json([
            'message'  => 'Kamu masuk daftar tunggu (antrean ke-' . $entry->position() . '). '
                . 'Kalau ada slot kosong, slotnya kami tahan ' . Waitlist::HOLD_MINUTES . ' menit untukmu dan kami kabari lewat email.',
            'position' => $entry->position(),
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