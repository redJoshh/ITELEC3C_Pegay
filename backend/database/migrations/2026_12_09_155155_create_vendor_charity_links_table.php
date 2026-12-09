<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partnerships between a vendor and a charity (B7), plus the charity's
 * standing or manual pickup settings for that vendor (B8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_charity_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendor_profiles')->cascadeOnDelete();
            $table->foreignId('charity_id')->constrained('charity_profiles')->cascadeOnDelete();
            $table->enum('status', ['pending', 'approved', 'declined'])->default('pending');
            $table->unsignedSmallInteger('priority_order')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->enum('pick_up_mode', ['manual', 'standing'])->default('manual');
            $table->json('pickup_days')->nullable();
            $table->time('standing_pickup_start')->nullable();
            $table->time('standing_pickup_end')->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'charity_id']);
            $table->index(['vendor_id', 'status', 'priority_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_charity_links');
    }
};
