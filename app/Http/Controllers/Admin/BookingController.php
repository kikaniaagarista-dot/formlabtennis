<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Support\AdminNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $paymentStatus = $request->input('payment_status');

        $query = Booking::with('user');

        // Pencarian nama member, kelas, dan tanggal
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('class_name', 'like', "%{$search}%")
                    ->orWhere('booking_date', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter status booking
        if ($status) {
            $query->where('status', $status);
        }

        // Filter status pembayaran
        if ($paymentStatus) {
            $query->where('payment_status', $paymentStatus);
        }

        // Kartu ringkasan, dihitung dari hasil filter yang sama.
        $summary = [
            'total'     => (clone $query)->count(),
            'active'    => (clone $query)->where('status', 'confirmed')->count(),
            'waiting'   => (clone $query)->where('status', 'pending')->count(),
            'cancelled' => (clone $query)->where('status', 'cancelled')->count(),
        ];

        // Booking yang sudah lewat (dibatalkan, atau semua jadwalnya sudah lewat)
        // ditandai is_past = 1 dan ditaruh di bawah. Sisanya: yang terbaru di atas.
        $today = now('Asia/Makassar')->toDateString();

        $query->select('bookings.*')
            ->selectRaw("
                CASE
                    WHEN bookings.status = 'cancelled' THEN 1
                    WHEN COALESCE(
                        (SELECT MAX(cs.schedule_date)
                           FROM booking_schedules bs
                           JOIN class_schedules cs ON cs.id = bs.schedule_id
                          WHERE bs.booking_id = bookings.id),
                        bookings.booking_date
                    ) < ? THEN 1
                    ELSE 0
                END AS is_past
            ", [$today])
            ->orderBy('is_past')
            ->latest();

        $bookings = $query->paginate(10)->withQueryString();

         return view('admin.bookings', compact('bookings', 'summary'));
    }


    public function update(Request $request, Booking $booking)
    {
        $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled',
            'payment_status' => 'required|in:unpaid,paid',
        ]);

        $wasPaid  = $booking->payment_status === 'paid';
        $nowPaid  = $request->payment_status === 'paid';
        $status   = $request->status;
        $message  = 'Booking updated successfully!';

        // Admin baru saja menandai LUNAS → booking otomatis CONFIRMED.
        if (! $wasPaid && $nowPaid) {
            $status = 'confirmed';
            $message = 'Payment marked as paid. Booking #' . $booking->id . ' is now confirmed.';

            if (! $this->hasRoomFor($booking)) {
                $message .= ' Warning: this schedule is now over capacity. Please check it.';
            }
        }

        DB::transaction(function () use ($booking, $request, $status, $wasPaid, $nowPaid) {
            $booking->update([
                'status'              => $status,
                'payment_status'      => $request->payment_status,
                'payment_verified_at' => $nowPaid ? ($booking->payment_verified_at ?? now()) : null,
            ]);

            // Catat pembayaran manual supaya ikut muncul di halaman Payments & total pemasukan.
            if (! $wasPaid && $nowPaid && ! $booking->paymentTransactions()->whereNotNull('paid_at')->exists()) {
                PaymentTransaction::create([
                    'booking_id'         => $booking->id,
                    'order_id'           => 'MANUAL-' . $booking->id . '-' . now()->format('YmdHis'),
                    'payment_type'       => 'manual',
                    'gross_amount'       => $booking->total_price,
                    'transaction_status' => 'settlement',
                    'transaction_time'   => now(),
                    'paid_at'            => now(),
                ]);
            }

            // Admin membatalkan status lunas → hapus catatan pembayaran manualnya.
            if ($wasPaid && ! $nowPaid) {
                $booking->paymentTransactions()->where('order_id', 'like', 'MANUAL-%')->delete();
            }
        });

        // Kirim email bukti bayar ke member.
        if (! $wasPaid && $nowPaid) {
            AdminNotifier::memberReceipt($booking->fresh(), 'manual qris');
        }

        return redirect('/admin/bookings')
            ->with('success', $message);
    }

    public function destroy(Booking $booking)
    {
        $booking->delete();

        return redirect('/admin/bookings')
            ->with('success', 'Booking deleted successfully!');
    }

    /**
     * Hapus banyak booking sekaligus (dari kotak centang).
     */
       /**
     * Hapus banyak booking sekaligus (dari kotak centang).
     */
    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Pilih minimal satu booking untuk dihapus.',
        ]);

        $deleted = Booking::whereIn('id', $data['ids'])->delete();

        return redirect()->back()
            ->with('success', $deleted . ' booking berhasil dihapus.');
    }
    /**
     * Apakah semua jadwal booking ini masih muat untuk pesertanya
     * (dihitung bersama booking aktif lain)?
     */
    private function hasRoomFor(Booking $booking): bool
    {
        foreach ($booking->schedules as $schedule) {
            $booked = DB::table('booking_schedules')
                ->join('bookings', 'booking_schedules.booking_id', '=', 'bookings.id')
                ->where('booking_schedules.schedule_id', $schedule->id)
                ->where('bookings.status', '!=', 'cancelled')
                ->where('bookings.id', '!=', $booking->id)
                ->sum('bookings.participants');

            if ($booking->participants > $schedule->capacity - $booked) {
                return false;
            }
        }

        return true;
    }
}
