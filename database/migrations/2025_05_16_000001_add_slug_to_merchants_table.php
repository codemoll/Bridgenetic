<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('business_name');
        });

        // Generate slugs for existing merchants
        $merchants = \App\Models\Merchant::all();
        foreach ($merchants as $merchant) {
            $baseSlug = Str::slug($merchant->business_name);
            $slug = $baseSlug ?: 'merchant';
            $count = 1;
            while (\App\Models\Merchant::where('slug', $slug)->where('id', '!=', $merchant->id)->exists()) {
                $slug = $baseSlug . '-' . $count++;
            }
            $merchant->update(['slug' => $slug]);
        }
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
