<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 0 correction: verification and active state live on `users` only,
 * as one `verification_status` enum. Profiles keep business details only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('picture_with_id');
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])
                ->default('pending')
                ->after('avatar')
                ->index();
            $table->timestamp('restricted_until')->nullable()->after('no_show_count');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_verified');
        });

        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->dropIndex(['is_verified']);
        });

        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->dropColumn(['is_verified', 'is_active']);
            $table->string('contact_number', 20)->nullable()->change();
        });

        Schema::table('charity_profiles', function (Blueprint $table) {
            $table->dropIndex(['is_verified']);
        });

        Schema::table('charity_profiles', function (Blueprint $table) {
            $table->dropColumn(['is_verified', 'is_active']);
            $table->string('registration_number')->nullable()->after('charity_name');
            $table->string('organization_type')->nullable()->after('registration_number');
            $table->string('service_area')->nullable()->after('organization_type');
            $table->string('contact_role')->nullable()->after('service_area');
        });
    }

    /**
     * Restores the old columns with their defaults; verification values are not carried back.
     */
    public function down(): void
    {
        Schema::table('charity_profiles', function (Blueprint $table) {
            $table->dropColumn(['registration_number', 'organization_type', 'service_area', 'contact_role']);
            $table->string('is_verified')->default('pending')->index();
            $table->boolean('is_active')->default(true);
        });

        Schema::table('vendor_profiles', function (Blueprint $table) {
            $table->integer('contact_number')->nullable()->change();
            $table->string('is_verified')->default('pending')->index();
            $table->boolean('is_active')->default(true);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_verified')->default(false);
            $table->dropIndex(['verification_status']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['verification_status', 'avatar', 'restricted_until']);
        });
    }
};
