<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\MidtransService;
use App\Support\AdminNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;


class MidtransNotificationController extends Controller
{
    /**
     * Alamat yang dipanggil server Midtrans setiap status pembayaran berubah.
     * POST /midtrans/notification
     */
    public function __invoke(Request $request, MidtransService $midtrans)
    {
        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');

        // 1. Order yang bukan milik kita (misalnya tes dari dashboard) → abaikan.
        if ($orderId === '' || ! PaymentTransaction::where('order_id', $orderId)->exists()) {
            Log::info('Midtrans: notifikasi untuk order tidak dikenal', ['order_id' => $orderId]);

            return response()->json(['message' => 'ignored']);
        }

        // 2. Cek tanda tangan (bukti bahwa notifikasi benar-benar dari Midtrans).
        $signatureOk = $midtrans->signatureMatches($payload);

        if (! $signatureOk) {
            Log::warning('Midtrans: signature tidak cocok', ['order_id' => $orderId]);
        }

        // 3. Tanya status asli ke server Midtrans.
        //    Kalau server Midtrans menolak / gagal dihubungi, pakai isi notifikasi,
        //    TAPI hanya kalau tanda tangannya cocok.
        try {
            $status = $midtrans->fetchStatus($orderId);
        } catch (\Throwable $e) {
            Log::warning('Midtrans: cek status gagal', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
            ]);

            if (! $signatureOk) {
                // 500 → Midtrans akan mengirim ulang notifikasi nanti.
                return response()->json(['message' => 'retry later'], 500);
            }

            $status = $payload;
        }

        if (($status['order_id'] ?? null) !== $orderId) {
            return response()->json(['message' => 'ignored']);
        }

        // 4. Terapkan ke database.
        $result = $midtrans->applyStatus($status);

        Log::info('Midtrans: notifikasi diproses', [
            'order_id' => $orderId,
            'status'   => $status['transaction_status'] ?? null,
            'result'   => $result,
        ]);

        // 5. Kabari admin dan member.
        $this->notifyAdmin($orderId, $status, $result);

        return response()->json(['message' => 'ok', 'result' => $result]);
    }  
    
    private function notifyAdmin(string $orderId, array $status, string $result): void
    {
        $booking = PaymentTransaction::where('order_id', $orderId)->first()?->booking;

        AdminNotifier::handlePaymentResult($booking, $status, $result);
    }
}