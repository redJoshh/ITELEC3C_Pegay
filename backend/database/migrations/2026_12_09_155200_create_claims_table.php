<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A user's claim on a listing. The vendor accepts it, and the claimer enters
 * the server-generated 4-digit pickup code that only the vendor can see.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'picked_up', 'cancelled', 'declined', 'expired', 'no_show'])
                ->default('pending');
            $table->char('pickup_code', 4);
            $table->unsignedTinyInteger('code_attempts')->default(0);
            $table->boolean('is_auto')->default(false);
            $table->timestamp('claimed_at');
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['listing_id', 'user_id']);
            $table->index(['user_id', 'status']);
            $table->index(['listing_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claims');
    }
};
