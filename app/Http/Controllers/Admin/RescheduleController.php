<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Notifications\BookingRescheduled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Admin memindahkan jadwal latihan booking member
 * (misalnya karena hujan atau lapangan dipakai).
 */
class RescheduleController extends Controller
{
    /**
     * Halaman pilih jadwal pengganti.
     */
    public function edit(Booking $booking)
    {
        $booking->load(['user', 'schedules.location']);

        if ($booking->status === 'cancelled') {
            return redirect('/admin/bookings')->withErrors('Booking yang dibatalkan tidak bisa di-reschedule.');
        }

        $today = now('Asia/Makassar')->toDateString();
        $ownIds = $booking->schedules->pluck('id');

        $sessions = $booking->schedules
            ->sortBy(fn ($s) => $s->schedule_date->format('Y-m-d') . ' ' . $s->start_time)
            ->map(function ($session) use ($booking, $today, $ownIds) {
                $isPast = $session->schedule_date->toDateString() < $today;

                // Jadwal pengganti: kelas sama, belum lewat, belum dipakai booking ini, slot cukup.
                $options = $isPast ? collect() : ClassSchedule::with('location')
                    ->where('class_id', $session->class_id)
                    ->where('is_available', true)
                    ->whereDate('schedule_date', '>=', $today)
                    ->whereNotIn('id', $ownIds)
                    ->orderBy('schedule_date')
                    ->orderBy('start_time')
                    ->get()
                    ->map(fn ($s) => [
                        'schedule' => $s,
                        'left'     => $this->slotsLeft($s, $booking),
                    ])
                    // Raket yang dipinjam booking ini juga harus tersedia di jadwal pengganti.
                    ->filter(fn ($o) => $o['left'] >= $booking->participants
                        && $o['schedule']->racketsLeft($booking->id) >= (int) $booking->rackets)
                    ->values();

                return compact('session', 'isPast', 'options');
            })
            ->values();

        return view('admin.booking-reschedule', compact('booking', 'sessions'));
    }

    /**
     * Simpan perpindahan jadwal.
     */
    public function update(Request $request, Booking $booking)
    {
        $moves = collect($request->input('moves', []))
            ->filter(fn ($new, $old) => filled($new) && (int) $new !== (int) $old)
            ->mapWithKeys(fn ($new, $old) => [(int) $old => (int) $new]);

        if ($moves->isEmpty()) {
            return back()->withErrors('Pilih minimal satu jadwal pengganti.');
        }

        if ($moves->values()->unique()->count() !== $moves->count()) {
            return back()->withErrors('Dua sesi tidak boleh dipindah ke jadwal yang sama.');
        }

        $today = now('Asia/Makassar')->toDateString();

        try {
            $changes = DB::transaction(function () use ($booking, $moves, $today) {
                $booking = Booking::lockForUpdate()->with('schedules')->findOrFail($booking->id);

                if ($booking->status === 'cancelled') {
                    throw new \RuntimeException('Booking yang dibatalkan tidak bisa di-reschedule.');
                }

                $ownIds = $booking->schedules->pluck('id');
                $changes = [];

                foreach ($moves as $oldId => $newId) {
                    $old = $booking->schedules->firstWhere('id', $oldId);

                    if (! $old) {
                        throw new \RuntimeException('Jadwal lama tidak ditemukan di booking ini.');
                    }

                    if ($old->schedule_date->toDateString() < $today) {
                        throw new \RuntimeException('Sesi yang sudah lewat tidak bisa dipindah.');
                    }

                    // Kunci jadwal tujuan supaya tidak rebutan slot dengan booking lain.
                    $new = ClassSchedule::lockForUpdate()->with('location')->find($newId);

                    if (! $new
                        || (int) $new->class_id !== (int) $old->class_id
                        || ! $new->is_available
                        || $new->schedule_date->toDateString() < $today
                        || $ownIds->contains($newId)) {
                        throw new \RuntimeException('Jadwal pengganti tidak valid.');
                    }

                    if ($this->slotsLeft($new, $booking) < $booking->participants) {
                        throw new \RuntimeException(
                            'Slot jadwal ' . $new->schedule_date->format('d M Y') . ' tidak cukup untuk '
                            . $booking->participants . ' peserta.'
                        );
                    }

                    if ($new->racketsLeft($booking->id) < (int) $booking->rackets) {
                        throw new \RuntimeException(
                            'Raket di jadwal ' . $new->schedule_date->format('d M Y') . ' tidak cukup untuk '
                            . $booking->rackets . ' raket pinjaman booking ini.'
                        );
                    }

                    $changes[] = ['from' => $old, 'to' => $new];
                }

                // Pindahkan: hapus sesi lama, pasang sesi baru.
                DB::table('booking_schedules')
                    ->where('booking_id', $booking->id)
                    ->whereIn('schedule_id', $moves->keys())
                    ->delete();

                foreach ($moves as $newId) {
                    DB::table('booking_schedules')->insert([
                        'booking_id'  => $booking->id,
                        'schedule_id' => $newId,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }

                // Tanggal & jam utama booking = sesi paling awal.
                $first = $booking->schedules()->orderBy('schedule_date')->orderBy('start_time')->first();

                $booking->update([
                    'booking_date' => $first->schedule_date->format('Y-m-d'),
                    'booking_time' => $first->start_time,
                    'schedule_id'  => $first->id,
                ]);

                return $changes;
            });
        } catch (\RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        // Kabari member lewat email (kalau email gagal, perpindahan tetap tersimpan).
        try {
            $booking->user?->notify(new BookingRescheduled($booking, $changes));
        } catch (\Throwable $e) {
            Log::warning('Email reschedule gagal dikirim', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
        }

        return redirect('/admin/bookings')
            ->with('success', 'Jadwal booking #' . $booking->id . ' berhasil dipindah dan member sudah dikabari lewat email.');
    }

    /**
     * Sisa slot sebuah jadwal, tanpa menghitung booking ini sendiri.
     */
    private function slotsLeft(ClassSchedule $schedule, Booking $booking): int
    {
        $booked = DB::table('booking_schedules')
            ->join('bookings', 'booking_schedules.booking_id', '=', 'bookings.id')
            ->where('booking_schedules.schedule_id', $schedule->id)
            ->where('bookings.status', '!=', 'cancelled')
            ->where('bookings.id', '!=', $booking->id)
            ->sum('bookings.participants');

        // Slot yang sedang ditahan untuk antrean daftar tunggu juga tidak boleh dipakai.
        $held = \App\Models\Waitlist::heldMap([$schedule->id])[$schedule->id] ?? 0;

        return (int) $schedule->capacity - (int) $booked - $held;
    }
}