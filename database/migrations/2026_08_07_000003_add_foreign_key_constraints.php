<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite rebuilds tables when adding constraints and cannot preserve
        // the existing performance indexes reliably. The base migrations
        // already define the required relations for the SQLite test database.
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        foreach ($this->foreignKeys() as $table => $keys) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($keys as [$column, $on, $onDelete]) {
                try {
                    Schema::table($table, function (Blueprint $blueprint) use ($column, $on, $onDelete) {
                        $blueprint->foreign($column)->references('id')->on($on)->onDelete($onDelete);
                    });
                } catch (QueryException $exception) {
                    // Most of these relations are already declared by the table's
                    // own create migration (foreignId()->constrained()), so the
                    // constraint exists and nothing is missing. Any other failure
                    // still aborts the migration.
                    if (! $this->isDuplicateConstraint($exception)) {
                        throw $exception;
                    }
                }
            }
        }
    }

    /**
     * Every foreign key this migration expects: table => [column, referenced
     * table, on-delete action].
     *
     * @return array<string, array<int, array{0: string, 1: string, 2: string}>>
     */
    private function foreignKeys(): array
    {
        return [
            'products' => [
                ['business_id', 'businesses', 'cascade'],
                ['category_id', 'categories', 'set null'],
            ],
            'sales' => [
                ['business_id', 'businesses', 'cascade'],
                ['party_id', 'parties', 'set null'],
            ],
            'purchases' => [
                ['business_id', 'businesses', 'cascade'],
                ['party_id', 'parties', 'set null'],
            ],
            'parties' => [
                ['business_id', 'businesses', 'cascade'],
            ],
            'sale_details' => [
                ['sale_id', 'sales', 'cascade'],
                ['product_id', 'products', 'cascade'],
            ],
            'purchase_details' => [
                ['purchase_id', 'purchases', 'cascade'],
                ['product_id', 'products', 'cascade'],
            ],
            'warehouses' => [
                ['business_id', 'businesses', 'cascade'],
            ],
            'warehouse_stocks' => [
                ['warehouse_id', 'warehouses', 'cascade'],
                ['product_id', 'products', 'cascade'],
            ],
            'stock_transfers' => [
                ['business_id', 'businesses', 'cascade'],
                ['from_warehouse_id', 'warehouses', 'cascade'],
                ['to_warehouse_id', 'warehouses', 'cascade'],
            ],
            'loyalty_programs' => [
                ['business_id', 'businesses', 'cascade'],
            ],
            'loyalty_transactions' => [
                ['business_id', 'businesses', 'cascade'],
                ['party_id', 'parties', 'cascade'],
                ['program_id', 'loyalty_programs', 'cascade'],
            ],
            'customer_interactions' => [
                ['business_id', 'businesses', 'cascade'],
                ['party_id', 'parties', 'cascade'],
            ],
            'receipts' => [
                ['business_id', 'businesses', 'cascade'],
                ['sale_id', 'sales', 'set null'],
                ['purchase_id', 'purchases', 'set null'],
            ],
            'insurance_companies' => [
                ['business_id', 'businesses', 'cascade'],
            ],
            'insurance_policies' => [
                ['business_id', 'businesses', 'cascade'],
                ['company_id', 'insurance_companies', 'cascade'],
            ],
            'insurance_claims' => [
                ['business_id', 'businesses', 'cascade'],
                ['policy_id', 'insurance_policies', 'cascade'],
            ],
            'batch_lots' => [
                ['business_id', 'businesses', 'cascade'],
                ['product_id', 'products', 'cascade'],
            ],
            'recall_events' => [
                ['business_id', 'businesses', 'cascade'],
            ],
            'traceability_logs' => [
                ['business_id', 'businesses', 'cascade'],
                ['batch_lot_id', 'batch_lots', 'cascade'],
            ],
            'users' => [
                ['business_id', 'businesses', 'set null'],
            ],
            'plan_subscribes' => [
                ['business_id', 'businesses', 'cascade'],
                ['plan_id', 'plans', 'cascade'],
            ],
        ];
    }

    private function isDuplicateConstraint(QueryException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'already exists')
            || str_contains($message, 'Duplicate foreign key');
    }

    public function down(): void
    {
        // Drop foreign keys
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['category_id']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['party_id']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['party_id']);
        });

        Schema::table('parties', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });

        Schema::table('sale_details', function (Blueprint $table) {
            $table->dropForeign(['sale_id']);
            $table->dropForeign(['product_id']);
        });

        Schema::table('purchase_details', function (Blueprint $table) {
            $table->dropForeign(['purchase_id']);
            $table->dropForeign(['product_id']);
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });

        Schema::table('warehouse_stocks', function (Blueprint $table) {
            $table->dropForeign(['warehouse_id']);
            $table->dropForeign(['product_id']);
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['from_warehouse_id']);
            $table->dropForeign(['to_warehouse_id']);
        });

        Schema::table('loyalty_programs', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });

        Schema::table('loyalty_transactions', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['party_id']);
            $table->dropForeign(['program_id']);
        });

        Schema::table('customer_interactions', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['party_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('receipts', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['sale_id']);
            $table->dropForeign(['purchase_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('insurance_companies', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });

        Schema::table('insurance_policies', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['company_id']);
        });

        Schema::table('insurance_claims', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['policy_id']);
        });

        Schema::table('batch_lots', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['product_id']);
        });

        Schema::table('recall_events', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });

        Schema::table('traceability_logs', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['batch_lot_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });

        Schema::table('plan_subscribes', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['plan_id']);
        });
    }
};
