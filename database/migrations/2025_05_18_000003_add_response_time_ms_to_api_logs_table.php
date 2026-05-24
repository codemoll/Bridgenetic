<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('api_logs', 'response_time_ms')) {
            Schema::table('api_logs', function (Blueprint $table) {
                $table->integer('response_time_ms')->nullable()->after('ip_address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('api_logs', 'response_time_ms')) {
            Schema::table('api_logs', function (Blueprint $table) {
                $table->dropColumn('response_time_ms');
            });
        }
    }
};
