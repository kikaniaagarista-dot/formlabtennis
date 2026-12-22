<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Level member (Rookie, Rally, Volley, Smash, Ace).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('level', 20)->default('rookie')->after('role');
            // Level tertinggi yang pernah dicapai (voucher hanya diberikan sekali per level).
            $table->string('level_peak', 20)->default('rookie')->after('level');
            $table->date('last_trained_at')->nullable()->after('level_peak');
            $table->timestamp('level_dropped_at')->nullable()->after('last_trained_at');
            $table->timestamp('level_warned_at')->nullable()->after('level_dropped_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['level', 'level_peak', 'last_trained_at', 'level_dropped_at', 'level_warned_at']);
        });
    }
};