<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pinjam raket:
     * - class_schedules.rackets = jumlah raket coach yang disediakan di jadwal itu (0 = tidak ada)
     * - bookings.rackets        = jumlah raket yang dipinjam booking itu (berlaku di setiap sesinya)
     */
    public function up(): void
    {
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->unsignedSmallInteger('rackets')->default(0)->after('capacity');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedSmallInteger('rackets')->default(0)->after('participants');
        });
    }

    public function down(): void
    {
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->dropColumn('rackets');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('rackets');
        });
    }
};