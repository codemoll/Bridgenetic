<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('merchant_kyc', function (Blueprint $table) {
            $table->string('website', 500)->nullable()->after('last_name');
            $table->text('business_description')->nullable()->after('website');
        });
    }
    public function down(): void
    {
        Schema::table('merchant_kyc', function (Blueprint $table) {
            $table->dropColumn(['website', 'business_description']);
        });
    }
};
