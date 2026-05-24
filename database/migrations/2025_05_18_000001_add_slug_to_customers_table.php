<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('customer_name');
            $table->unique(['merchant_id', 'slug'], 'customers_merchant_id_slug_unique');
            $table->index('slug', 'customers_slug_index');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_merchant_id_slug_unique');
            $table->dropIndex('customers_slug_index');
            $table->dropColumn('slug');
        });
    }
};
