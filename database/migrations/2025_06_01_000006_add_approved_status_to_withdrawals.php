<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add 'approved' and 'completed' to the withdrawals status enum.
     *
     * The WithdrawalService approval workflow requires 'approved' status
     * for withdrawals that pass the auto-approve threshold or are manually approved.
     * The 'completed' status is used when the payout is successfully processed.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE withdrawals MODIFY COLUMN status ENUM('pending', 'approved', 'processing', 'completed', 'successful', 'failed', 'rejected') DEFAULT 'pending'");
    }

    /**
     * Reverse the migration.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE withdrawals MODIFY COLUMN status ENUM('pending', 'processing', 'successful', 'failed', 'rejected') DEFAULT 'pending'");
    }
};
