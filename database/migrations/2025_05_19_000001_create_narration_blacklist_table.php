<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('narration_blacklist', function (Blueprint $table) {
            $table->id();
            $table->string('word', 100);
            $table->enum('category', ['blacklist', 'bank', 'institution', 'government', 'fraud_pattern']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('narration_blacklist');
    }
};
