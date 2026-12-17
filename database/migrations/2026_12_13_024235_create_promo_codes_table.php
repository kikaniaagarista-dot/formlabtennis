<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('type')->default('percent');      // percent | fixed
            $table->unsignedInteger('value');                 // 10 (= 10%) atau 50000 (= Rp50.000)
            $table->unsignedInteger('max_uses')->nullable();  // kosong = tanpa batas
            $table->boolean('one_per_member')->default(true);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('promo_code')->nullable()->after('total_price');
            $table->unsignedInteger('discount_amount')->default(0)->after('promo_code');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['promo_code', 'discount_amount']);
        });

        Schema::dropIfExists('promo_codes');
    }
};