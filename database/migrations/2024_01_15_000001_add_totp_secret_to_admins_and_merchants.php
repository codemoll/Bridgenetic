<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add TOTP secret fields to admins and merchants tables for 2FA readiness.
     */
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->text('totp_secret')->nullable()->after('password');
            $table->boolean('totp_enabled')->default(false)->after('totp_secret');
        });

        Schema::table('merchants', function (Blueprint $table) {
            $table->text('totp_secret')->nullable()->after('password');
            $table->boolean('totp_enabled')->default(false)->after('totp_secret');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table) {
            $table->dropColumn(['totp_secret', 'totp_enabled']);
        });

        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn(['totp_secret', 'totp_enabled']);
        });
    }
};
