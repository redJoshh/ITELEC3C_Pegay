<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Surplus food posted by a vendor. `listing_status` follows the cascade:
 * priority (partners only) -> public -> claimed -> picked_up,
 * or expired (nobody came) / cancelled (vendor cancelled).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendor_profiles')->cascadeOnDelete();
            $table->string('food_name');
            $table->text('food_description')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('quantity');
            $table->string('photo_path')->nullable();
            $table->timestamp('pickup_start');
            $table->timestamp('pickup_end');
            $table->timestamp('priority_ends_at')->nullable();
            $table->timestamp('opened_to_public_at')->nullable();
            $table->enum('listing_status', ['priority', 'public', 'claimed', 'picked_up', 'expired', 'cancelled'])
                ->default('priority');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['listing_status', 'pickup_end']);
            $table->index(['vendor_id', 'listing_status']);
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
