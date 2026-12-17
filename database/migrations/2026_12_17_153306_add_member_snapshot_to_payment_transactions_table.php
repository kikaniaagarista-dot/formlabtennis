<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan salinan data member & kelas di setiap transaksi.
 * Jadi walaupun booking atau akun member nanti dihapus,
 * riwayat pembayaran tetap menampilkan siapa yang membayar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('booking_id')->constrained()->nullOnDelete();
            $table->string('member_name')->nullable()->after('user_id');
            $table->string('member_email')->nullable()->after('member_name');
            $table->string('class_name')->nullable()->after('member_email');
            $table->string('schedule_label')->nullable()->after('class_name');
            $table->unsignedInteger('participants')->nullable()->after('schedule_label');
        });

        // Isi data untuk transaksi lama yang booking-nya masih ada.
        DB::table('payment_transactions')
            ->whereNotNull('booking_id')
            ->orderBy('id')
            ->each(function ($payment) {
                $booking = DB::table('bookings')->where('id', $payment->booking_id)->first();

                if (! $booking) {
                    return;
                }

                $user = DB::table('users')->where('id', $booking->user_id)->first();

                DB::table('payment_transactions')->where('id', $payment->id)->update([
                    'user_id'        => $user?->id,
                    'member_name'    => $user?->name,
                    'member_email'   => $user?->email,
                    'class_name'     => $booking->class_name,
                    'schedule_label' => trim($booking->booking_date . ' ' . substr((string) $booking->booking_time, 0, 5)),
                    'participants'   => $booking->participants,
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['member_name', 'member_email', 'class_name', 'schedule_label', 'participants']);
        });
    }
};