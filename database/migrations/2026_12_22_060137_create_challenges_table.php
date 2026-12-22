<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('difficulty')->default('mudah'); // mudah | sedang | sulit
            $table->unsignedTinyInteger('reward_percent')->default(10);
            $table->unsignedInteger('reward_max')->default(50000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('challenge_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('note', 500)->nullable();        // catatan member, contoh: "siap dicek sesi Sabtu"
            $table->string('status')->default('pending'); // pending | approved | rejected
            $table->string('admin_note', 500)->nullable();
            $table->foreignId('promo_code_id')->nullable()->constrained('promo_codes')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'challenge_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_submissions');
        Schema::dropIfExists('challenges');
    }
};