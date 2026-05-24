<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Add Flutterwave-related columns to existing tables for payment infrastructure support.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('provider_fee', 16, 2)->default(0)->after('fee');
            $table->decimal('bridgenetic_fee', 16, 2)->default(0)->after('provider_fee');
            $table->string('flutterwave_reference', 255)->nullable()->unique()->after('provider_payload');
            $table->timestamp('verified_at')->nullable()->after('processed_at');
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->string('bank_code', 10)->nullable()->after('account_number');
            $table->string('flutterwave_reference', 255)->nullable()->after('reference');
            $table->text('failure_reason')->nullable()->after('rejection_reason');
            $table->tinyInteger('retry_count')->default(0)->after('failure_reason');
            $table->timestamp('approved_at')->nullable()->after('processed_at');
        });

        Schema::table('providers', function (Blueprint $table) {
            $table->enum('health_status', ['operational', 'degraded', 'down'])->default('operational')->after('status');
            $table->timestamp('last_health_check_at')->nullable()->after('last_health_check');
        });

        Schema::table('webhook_logs', function (Blueprint $table) {
            $table->tinyInteger('delivery_attempts')->default(0)->after('attempts');
            $table->timestamp('last_attempt_at')->nullable()->after('next_retry_at');
            $table->timestamp('completed_at')->nullable()->after('last_attempt_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Drop only the newly added columns without affecting existing data.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['flutterwave_reference']);
            $table->dropColumn([
                'provider_fee',
                'bridgenetic_fee',
                'flutterwave_reference',
                'verified_at',
            ]);
        });

        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropColumn([
                'bank_code',
                'flutterwave_reference',
                'failure_reason',
                'retry_count',
                'approved_at',
            ]);
        });

        Schema::table('providers', function (Blueprint $table) {
            $table->dropColumn([
                'health_status',
                'last_health_check_at',
            ]);
        });

        Schema::table('webhook_logs', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_attempts',
                'last_attempt_at',
                'completed_at',
            ]);
        });
    }
};
