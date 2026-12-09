<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vendors a user saved/follows (frontend follows.jsx, Saved page).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained('vendor_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'vendor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('follows');
    }
};
