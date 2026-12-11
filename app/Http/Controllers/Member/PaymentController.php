<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\MidtransService;
use App\Support\AdminNotifier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class PaymentController extends Controller
{
    /**
     * Dipanggil saat member menekan tombol "Bayar dengan GoPay / QRIS".
     * Mengembalikan snap_token dalam bentuk JSON.
     */
    public function createSnapToken($id, MidtransService $midtrans)
    {        // Mode uji coba: hanya admin yang boleh memakai Midtrans.
        if (config('midtrans.admin_only') && Auth::user()->role !== 'admin') {
            abort(403);
        }

        // Pembayaran sedang dinonaktifkan admin (maintenance).
        if (\App\Models\SiteSetting::paymentsPaused()) {
            return response()->json(['message' => \App\Models\SiteSetting::paymentsPausedMessage()], 503);
        }

        try {
            $transaction = DB::transaction(function () use ($id, $midtrans) {
                // Kunci baris booking supaya klik dua kali tidak membuat dua transaksi.
                $booking = Booking::where('user_id', Auth::id())
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($booking->status !== 'pending' || $booking->payment_status !== 'unpaid') {
                    throw new DomainException('Booking ini tidak sedang menunggu pembayaran.');
                }

                return $midtrans->getOrCreateSnapTransaction($booking);
            });
        } catch (ModelNotFoundException $e) {
            abort(404);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap gagal dibuat', [
                'booking_id' => $id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal menghubungi layanan pembayaran. Silakan coba lagi.',
            ], 500);
        }

        return response()->json([
            'snap_token' => $transaction->snap_token,
            'order_id'   => $transaction->order_id,
        ]);
 
    }

    
    /**
     * Dipanggil halaman pembayaran setelah jendela Midtrans selesai.
     * Menanyakan status langsung ke server Midtrans, supaya booking langsung
     * terkonfirmasi walaupun kabar (webhook) dari Midtrans terlambat atau tidak sampai.
     */
    public function syncStatus($id, MidtransService $midtrans)
    {
        $booking = Booking::where('user_id', Auth::id())->findOrFail($id);

        if ($booking->payment_status !== 'paid') {
            $transaction = $booking->paymentTransactions()->latest()->first();

            if ($transaction) {
                try {
                    $status = $midtrans->fetchStatus($transaction->order_id);

                    if (($status['order_id'] ?? null) === $transaction->order_id) {
                        $result = $midtrans->applyStatus($status);

                        AdminNotifier::handlePaymentResult($booking, $status, $result);
                    }
                } catch (\Throwable $e) {
                    // Belum ada status di Midtrans / gangguan sementara: biarkan, webhook tetap jalan.
                    Log::info('Midtrans: sync status belum berhasil', [
                        'booking_id' => $booking->id,
                        'error'      => $e->getMessage(),
                    ]);
                }

                $booking->refresh();
            }
        }

        return response()->json([
            'status'         => $booking->status,
            'payment_status' => $booking->payment_status,
        ]);
    }

        /**
     * Member membatalkan booking yang belum dibayar (misalnya salah pencet).
     * Hasilnya sama dengan booking yang lewat batas 15 menit:
     * booking dibatalkan dan slotnya kembali tersedia.
     */
    public function cancel($id, MidtransService $midtrans)
    {
        $booking = Booking::where('user_id', Auth::id())->findOrFail($id);

        if ($booking->status !== 'pending' || $booking->payment_status !== 'unpaid') {
            return redirect()
                ->route('member.booking.payment', $booking->id)
                ->with('error', 'This booking can no longer be cancelled.');
        }

        // 1. Cek dulu ke Midtrans: jangan-jangan member sudah terlanjur bayar.
        $transaction = $booking->paymentTransactions()
            ->where('transaction_status', 'pending')
            ->latest()
            ->first();

        if ($transaction) {
            try {
                $status = $midtrans->fetchStatus($transaction->order_id);

                if (($status['order_id'] ?? null) === $transaction->order_id) {
                    $result = $midtrans->applyStatus($status);

                    AdminNotifier::handlePaymentResult($booking, $status, $result);
                }
            } catch (\Throwable $e) {
                // 404 = member belum memilih metode bayar. Aman, lanjut batalkan.
            }

            if ($booking->fresh()->payment_status === 'paid') {
                return redirect()
                    ->route('member.booking.payment', $booking->id)
                    ->with('success', 'Your payment has already been received, so this booking stays active.');
            }

            // 2. Tutup tagihan di Midtrans supaya nomor VA / QRIS tidak bisa dibayar lagi.
            //    Kalau gagal pun tidak masalah: uang yang masuk belakangan
            //    tetap ditangani applyStatus (aktif lagi atau ditandai needs review).
            try {
                $midtrans->expireTransaction($transaction->order_id);
            } catch (\Throwable $e) {
                Log::info('Midtrans: tagihan tidak bisa ditutup saat member membatalkan', [
                    'order_id' => $transaction->order_id,
                    'error'    => $e->getMessage(),
                ]);
            }

            $transaction->update(['transaction_status' => 'cancel']);
        }

        // 3. Batalkan booking (dikunci supaya tidak bentrok dengan webhook).
        $cancelled = DB::transaction(function () use ($booking) {
            $locked = Booking::lockForUpdate()->find($booking->id);

            if (! $locked || $locked->status !== 'pending' || $locked->payment_status !== 'unpaid') {
                return false;
            }

            $locked->update([
                'status'         => 'cancelled',
                'payment_status' => 'cancelled',
            ]);

            return true;
        });

        if (! $cancelled) {
            return redirect()
                ->route('member.booking.payment', $booking->id)
                ->with('error', 'This booking can no longer be cancelled.');
        }

        AdminNotifier::bookingCancelledByMember($booking);

        return redirect()
            ->route('member.booking.payment', $booking->id)
            ->with('success', 'Your booking has been cancelled. The slot is now available again.');
    }

    
    /**
     * Unduh bukti pembayaran (PDF) untuk booking yang sudah lunas.
     */
    public function receipt($id)
    {
        $booking = Booking::with(['user', 'schedules.location'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        if ($booking->payment_status !== 'paid') {
            return redirect()
                ->route('member.booking.payment', $booking->id)
                ->with('error', 'Bukti bayar hanya tersedia untuk booking yang sudah lunas.');
        }

        $transaction = $booking->paymentTransactions()
            ->whereNotNull('paid_at')
            ->latest('paid_at')
            ->first();

        // Logo dimasukkan langsung ke dalam PDF (base64), supaya tidak perlu internet.
        $logoPath = public_path('apple-touch-icon.png');
        $logo = is_file($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $html = view('member.receipt-pdf', compact('booking', 'transaction', 'logo'))->render();

        $pdf = new \Dompdf\Dompdf([
            'defaultFont'     => 'DejaVu Sans',
            'isRemoteEnabled' => false,
        ]);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();

        $fileName = 'Bukti-Bayar-FORMLAB-' . ($transaction->order_id ?? $booking->id) . '.pdf';

        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}