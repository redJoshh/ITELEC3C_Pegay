<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->after('id')->constrained('roles');
            $table->string('full_name')->after('role_id');
            $table->string('phone_number', 20)->nullable()->after('email');
            $table->string('picture_with_id')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('no_show_count')->default(0);
            $table->softDeletes();
            $table->dropColumn('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropSoftDeletes();
            $table->dropColumn([
                'full_name',
                'phone_number',
                'picture_with_id',
                'is_verified',
                'is_active',
                'restricted_until',
                'no_show_count',
            ]);
            $table->string('name')->after('id');
        });
    }
};
