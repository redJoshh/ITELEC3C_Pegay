<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * OTP codes are stored as bcrypt hashes (A1), which need a string column.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('otps')->delete();

        Schema::table('otps', function (Blueprint $table) {
            $table->string('code')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Hashes cannot be cast back to integers, and codes only live for minutes, so they are cleared first.
     */
    public function down(): void
    {
        DB::table('otps')->delete();

        Schema::table('otps', function (Blueprint $table) {
            $table->integer('code')->change();
        });
    }
};
