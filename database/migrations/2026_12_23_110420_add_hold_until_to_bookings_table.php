<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Booking kelas privat lewat "Ambil slot & chat admin":
     * slot ditahan lebih lama (sampai hold_until) sebelum dilepas otomatis.
     * Booking biasa tetap null (batas bayar 15 menit seperti sebelumnya).
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('hold_until')->nullable()->after('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('hold_until');
        });
    }
};