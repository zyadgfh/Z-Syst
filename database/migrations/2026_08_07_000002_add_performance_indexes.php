<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index pass for the operational tables.
 *
 * Some of the columns named here never existed in the schema this repository
 * migrates: `products.is_active`, `products.expiry_date`, and
 * `loyalty_transactions.program_id` (the real column is `loyalty_program_id`).
 * Naming a missing column aborts the whole migration at the first statement, so
 * the PostgreSQL 17 job died here and never reached the migrations after it.
 *
 * Each index is now created only when every column it covers exists, and dropped
 * only when it exists. Where the columns are present nothing changes.
 */
return new class extends Migration
{
    /**
     * table => the column sets indexed on it.
     *
     * @return array<string, array<int, array<int, string>>>
     */
    private function indexes(): array
    {
        return [
            'products' => [['business_id', 'is_active'], ['expiry_date'], ['category_id'], ['created_at']],
            'sales' => [['business_id', 'sale_date'], ['party_id'], ['invoice_number'], ['created_at']],
            'purchases' => [['business_id', 'purchase_date'], ['party_id'], ['invoice_number'], ['created_at']],
            'parties' => [['business_id', 'type'], ['phone'], ['name']],
            'sale_details' => [['sale_id'], ['product_id'], ['sale_id', 'product_id']],
            'purchase_details' => [['purchase_id'], ['product_id'], ['purchase_id', 'product_id']],
            'loyalty_transactions' => [['business_id', 'created_at'], ['party_id'], ['program_id']],
            'customer_interactions' => [['business_id', 'created_at'], ['party_id'], ['user_id']],
            'receipts' => [['business_id', 'created_at'], ['receipt_number'], ['sale_id'], ['purchase_id']],
            'warehouses' => [['business_id', 'is_active']],
            'warehouse_stocks' => [['warehouse_id', 'product_id'], ['product_id']],
            'stock_transfers' => [['business_id', 'transfer_date'], ['from_warehouse_id'], ['to_warehouse_id'], ['status']],
            'users' => [['business_id', 'status'], ['email'], ['phone']],
            'businesses' => [['plan_subscribe_id'], ['status'], ['will_expire']],
        ];
    }

    public function up(): void
    {
        foreach ($this->indexes() as $table => $columnSets) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // Skip an index that already exists (some tables ship it from their
            // own create migration) and one whose columns are not all there.
            $wanted = array_values(array_filter(
                $columnSets,
                fn (array $columns): bool => $this->hasEveryColumn($table, $columns)
                    && ! Schema::hasIndex($table, $this->indexName($table, $columns))
            ));

            if ($wanted === []) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($wanted) {
                foreach ($wanted as $columns) {
                    $blueprint->index($columns);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes() as $table => $columnSets) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $existing = array_values(array_filter(
                $columnSets,
                fn (array $columns): bool => Schema::hasIndex($table, $this->indexName($table, $columns))
            ));

            if ($existing === []) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($existing) {
                foreach ($existing as $columns) {
                    $blueprint->dropIndex($columns);
                }
            });
        }
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function hasEveryColumn(string $table, array $columns): bool
    {
        foreach ($columns as $column) {
            if (! Schema::hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function indexName(string $table, array $columns): string
    {
        return $table.'_'.implode('_', $columns).'_index';
    }
};
