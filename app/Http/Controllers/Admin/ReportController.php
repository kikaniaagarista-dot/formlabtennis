<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Laporan pendapatan & aktivitas untuk admin (+ export ke Excel/CSV).
 */
class ReportController extends Controller
{
    private const TZ = 'Asia/Makassar';

    public function index(Request $request)
    {
        $year = (int) $request->input('year', now(self::TZ)->year);

        [$start, $end] = $this->yearRange($year);

        // Semua pembayaran lunas di tahun ini.
        $payments = PaymentTransaction::with('booking')
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->get();

        // Pendapatan per bulan (Jan–Des).
        $months = collect(range(1, 12))->map(function ($m) use ($payments, $year) {
            $inMonth = $payments->filter(
                fn ($p) => (int) $p->paid_at->copy()->timezone(self::TZ)->month === $m
            );

            return [
                'label'   => Carbon::create($year, $m, 1)->locale('id')->translatedFormat('M'),
                'name'    => Carbon::create($year, $m, 1)->locale('id')->translatedFormat('F'),
                'count'   => $inMonth->count(),
                'revenue' => (float) $inMonth->sum('gross_amount'),
            ];
        });

        // Kelas dengan pendapatan terbesar.
        $topClasses = $payments
            ->groupBy(fn ($p) => $p->booking->class_name ?? 'Tanpa kelas')
            ->map(fn ($group, $name) => [
                'name'    => $name,
                'count'   => $group->count(),
                'revenue' => (float) $group->sum('gross_amount'),
            ])
            ->sortByDesc('revenue')
            ->take(5)
            ->values();

        $summary = [
            'revenue'     => (float) $payments->sum('gross_amount'),
            'paid'        => $payments->count(),
            'bookings'    => Booking::whereBetween('created_at', [$start, $end])->count(),
            'new_members' => User::where('role', 'member')->whereBetween('created_at', [$start, $end])->count(),
        ];

        $maxRevenue = max(1, $months->max('revenue'));

        $firstYear = optional(PaymentTransaction::whereNotNull('paid_at')->oldest('paid_at')->first())
            ->paid_at?->year ?? now(self::TZ)->year;
        $years = range(now(self::TZ)->year, min($firstYear, now(self::TZ)->year));

        return view('admin.reports', compact('year', 'years', 'months', 'topClasses', 'summary', 'maxRevenue'));
    }

    /**
     * Unduh daftar pembayaran lunas dalam satu tahun sebagai file CSV (bisa dibuka di Excel).
     */
    public function export(Request $request)
    {
        $year = (int) $request->input('year', now(self::TZ)->year);

        [$start, $end] = $this->yearRange($year);

        $payments = PaymentTransaction::with(['booking.user', 'user'])
            ->whereNotNull('paid_at')
            ->whereBetween('paid_at', [$start, $end])
            ->orderBy('paid_at')
            ->get();

        $fileName = 'Laporan-Pembayaran-FORMLAB-' . $year . '.csv';

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');

            // BOM supaya Excel membaca huruf dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            // Excel Indonesia memakai titik koma (;) sebagai pemisah kolom.
            fputcsv($out, ['Tanggal Bayar (WITA)', 'Order ID', 'Member', 'Email', 'Kelas', 'Peserta', 'Metode', 'Nominal (Rp)'], ';');

            foreach ($payments as $p) {
                fputcsv($out, [
                    $p->paid_at->copy()->timezone(self::TZ)->format('Y-m-d H:i'),
                    $p->order_id,
                    $p->member_display_name ?? '-',
                    $p->member_display_email ?? '-',
                    $p->booking?->class_name ?? $p->class_name ?? '-',
                    $p->booking?->participants ?? $p->participants ?? '-',
                    $p->payment_type ?? '-',
                    (int) $p->gross_amount,
                ], ';');
            }

            fputcsv($out, ['', '', '', '', '', '', 'TOTAL', (int) $payments->sum('gross_amount')], ';');

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Awal & akhir tahun dalam WITA, diubah ke UTC (waktu yang disimpan di database).
     */
    private function yearRange(int $year): array
    {
        return [
            Carbon::create($year, 1, 1, 0, 0, 0, self::TZ)->utc(),
            Carbon::create($year, 12, 31, 23, 59, 59, self::TZ)->utc(),
        ];
    }
}