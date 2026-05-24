<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('virtual_accounts', function (Blueprint $table) {
            $table->string('provider_name')->default('strowallet')->after('provider_reference');
            $table->json('provider_payload')->nullable()->after('provider_name');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->string('provider_name')->nullable()->after('provider_reference');
            $table->string('provider_transaction_id')->nullable()->after('provider_name');
            $table->json('provider_payload')->nullable()->after('provider_transaction_id');
        });
    }

    public function down(): void
    {
        Schema::table('virtual_accounts', function (Blueprint $table) {
            $table->dropColumn(['provider_name', 'provider_payload']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['provider_name', 'provider_transaction_id', 'provider_payload']);
        });
    }
};
