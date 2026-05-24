<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merchants', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('business_email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->string('api_key')->unique()->nullable();
            $table->string('secret_key')->nullable();
            $table->string('webhook_url')->nullable();
            $table->decimal('available_balance', 16, 2)->default(0);
            $table->decimal('pending_balance', 16, 2)->default(0);
            $table->decimal('withdrawn_balance', 16, 2)->default(0);
            $table->enum('status', ['active', 'inactive', 'suspended', 'frozen'])->default('inactive');
            $table->enum('kyc_status', ['pending', 'submitted', 'approved', 'rejected'])->default('pending');
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['status', 'kyc_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchants');
    }
};
