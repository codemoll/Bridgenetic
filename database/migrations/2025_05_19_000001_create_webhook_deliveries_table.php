<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webhook_log_id')->constrained('webhook_logs')->cascadeOnDelete();
            $table->tinyInteger('attempt_number');
            $table->smallInteger('http_status')->nullable();
            $table->integer('response_time_ms')->nullable();
            $table->text('response_body')->nullable();
            $table->enum('status', ['pending', 'success', 'failed'])->default('pending');
            $table->timestamp('scheduled_at');
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('webhook_log_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
