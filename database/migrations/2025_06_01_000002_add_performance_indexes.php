<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Add performance indexes for common query patterns.
     *
     * Some indexes may already exist from original table creation migrations.
     * This migration ensures all required performance indexes are present,
     * skipping any that already exist to avoid duplicate index errors.
     */
    public function up(): void
    {
        // idx_transactions_flutterwave_ref on transactions(flutterwave_reference)
        // The flutterwave_reference column has a unique constraint which already provides
        // index functionality. We add a named index only if the unique index doesn't exist.
        if (Schema::hasColumn('transactions', 'flutterwave_reference')
            && !$this->indexExists('transactions', 'transactions_flutterwave_reference_unique')
        ) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->index('flutterwave_reference', 'idx_transactions_flutterwave_ref');
            });
        }

        // idx_transactions_merchant_status_type on transactions(merchant_id, status, type)
        if (!$this->indexExists('transactions', 'transactions_merchant_id_status_type_index')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->index(['merchant_id', 'status', 'type'], 'idx_transactions_merchant_status_type');
            });
        }

        // idx_virtual_accounts_merchant_status on virtual_accounts(merchant_id, status)
        if (!$this->indexExists('virtual_accounts', 'virtual_accounts_merchant_id_status_index')) {
            Schema::table('virtual_accounts', function (Blueprint $table) {
                $table->index(['merchant_id', 'status'], 'idx_virtual_accounts_merchant_status');
            });
        }

        // idx_wallet_ledgers_merchant_type on wallet_ledgers(merchant_id, type)
        if (!$this->indexExists('wallet_ledgers', 'wallet_ledgers_merchant_id_type_index')) {
            Schema::table('wallet_ledgers', function (Blueprint $table) {
                $table->index(['merchant_id', 'type'], 'idx_wallet_ledgers_merchant_type');
            });
        }

        // idx_withdrawals_merchant_status on withdrawals(merchant_id, status)
        if (!$this->indexExists('withdrawals', 'withdrawals_merchant_id_status_index')) {
            Schema::table('withdrawals', function (Blueprint $table) {
                $table->index(['merchant_id', 'status'], 'idx_withdrawals_merchant_status');
            });
        }

        // idx_webhook_logs_merchant_status on webhook_logs(merchant_id, status)
        if (!$this->indexExists('webhook_logs', 'webhook_logs_merchant_id_status_index')) {
            Schema::table('webhook_logs', function (Blueprint $table) {
                $table->index(['merchant_id', 'status'], 'idx_webhook_logs_merchant_status');
            });
        }

        // idx_provider_logs_provider_created on provider_logs(provider_name, created_at)
        if (Schema::hasTable('provider_logs')) {
            Schema::table('provider_logs', function (Blueprint $table) {
                $table->index(['provider_name', 'created_at'], 'idx_provider_logs_provider_created');
            });
        }

        // idx_narration_blacklist_active on narration_blacklist(is_active, category)
        if (Schema::hasTable('narration_blacklist')
            && !$this->indexExists('narration_blacklist', 'narration_blacklist_is_active_category_index')
        ) {
            Schema::table('narration_blacklist', function (Blueprint $table) {
                $table->index(['is_active', 'category'], 'idx_narration_blacklist_active');
            });
        }
    }

    /**
     * Reverse the performance indexes migration.
     *
     * Only drops indexes that were actually created by this migration
     * (i.e., those with the idx_ prefix naming convention).
     */
    public function down(): void
    {
        $indexesToDrop = [
            'transactions' => 'idx_transactions_flutterwave_ref',
            'virtual_accounts' => 'idx_virtual_accounts_merchant_status',
            'wallet_ledgers' => 'idx_wallet_ledgers_merchant_type',
            'withdrawals' => 'idx_withdrawals_merchant_status',
            'webhook_logs' => 'idx_webhook_logs_merchant_status',
        ];

        foreach ($indexesToDrop as $table => $index) {
            if (Schema::hasTable($table) && $this->indexExists($table, $index)) {
                Schema::table($table, function (Blueprint $table) use ($index) {
                    $table->dropIndex($index);
                });
            }
        }

        // Also handle idx_transactions_merchant_status_type
        if ($this->indexExists('transactions', 'idx_transactions_merchant_status_type')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropIndex('idx_transactions_merchant_status_type');
            });
        }

        if (Schema::hasTable('provider_logs') && $this->indexExists('provider_logs', 'idx_provider_logs_provider_created')) {
            Schema::table('provider_logs', function (Blueprint $table) {
                $table->dropIndex('idx_provider_logs_provider_created');
            });
        }

        if (Schema::hasTable('narration_blacklist') && $this->indexExists('narration_blacklist', 'idx_narration_blacklist_active')) {
            Schema::table('narration_blacklist', function (Blueprint $table) {
                $table->dropIndex('idx_narration_blacklist_active');
            });
        }
    }

    /**
     * Check if an index exists on a table.
     */
    private function indexExists(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        $driverName = $connection->getDriverName();

        if ($driverName === 'mysql' || $driverName === 'mariadb') {
            $indexes = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            return count($indexes) > 0;
        }

        if ($driverName === 'pgsql') {
            $indexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?", [$table, $indexName]);
            return count($indexes) > 0;
        }

        if ($driverName === 'sqlite') {
            $indexes = DB::select("SELECT name FROM sqlite_master WHERE type = 'index' AND name = ?", [$indexName]);
            return count($indexes) > 0;
        }

        return false;
    }
};
