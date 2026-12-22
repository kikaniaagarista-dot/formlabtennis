<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voucher pribadi: kode promo yang hanya bisa dipakai satu member,
 * plus batas maksimal potongan (untuk diskon persen).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('max_discount')->nullable()->after('value');
            $table->string('source', 30)->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['max_discount', 'source']);
        });
    }
};