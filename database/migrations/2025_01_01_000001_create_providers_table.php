<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->string('base_url', 255);
            $table->text('api_key');
            $table->text('secret_key');
            $table->text('webhook_secret')->nullable();
            $table->boolean('is_active')->default(true);
            $table->enum('status', ['operational', 'degraded', 'down'])->default('operational');
            $table->decimal('uptime_percentage', 5, 2)->default(100.00);
            $table->integer('avg_response_time')->nullable();
            $table->timestamp('last_health_check')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('providers');
    }
};
