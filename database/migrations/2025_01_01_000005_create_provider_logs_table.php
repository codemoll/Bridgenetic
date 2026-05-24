<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_logs', function (Blueprint $table) {
            $table->id();
            $table->string('provider_name', 50);
            $table->string('endpoint', 255);
            $table->json('request_payload')->nullable();
            $table->integer('http_status')->default(0);
            $table->integer('response_time_ms')->default(0);
            $table->json('response_payload')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_logs');
    }
};
