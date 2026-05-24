<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->enum('business_type', ['individual', 'registered_business'])->nullable()->after('phone');
            $table->string('business_category')->nullable()->after('business_type');
            $table->string('business_address')->nullable()->after('business_category');
            $table->string('city')->nullable()->after('business_address');
            $table->string('state')->nullable()->after('city');
            $table->string('country')->nullable()->default('Nigeria')->after('state');
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn([
                'business_type',
                'business_category',
                'business_address',
                'city',
                'state',
                'country',
            ]);
        });
    }
};
