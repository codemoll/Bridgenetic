<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('virtual_account_id')->nullable()->constrained()->nullOnDelete();
            $table->string('transaction_reference')->unique();
            $table->string('provider_reference')->nullable();
            $table->decimal('amount', 16, 2);
            $table->decimal('fee', 16, 2)->default(0);
            $table->decimal('net_amount', 16, 2);
            $table->string('currency', 5)->default('NGN');
            $table->string('payer_name')->nullable();
            $table->string('payer_bank')->nullable();
            $table->string('narration')->nullable();
            $table->enum('status', ['pending', 'successful', 'failed', 'reversed'])->default('pending');
            $table->enum('type', ['deposit', 'withdrawal'])->default('deposit');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['merchant_id', 'status', 'type']);
            $table->index('provider_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
