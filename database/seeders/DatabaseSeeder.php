<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Disable foreign key checks (driver-specific syntax)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }

        // Clear existing data
        $this->clearTables();

        // Enable foreign key checks
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        }

        // Run seeders
        $this->call([
            SubscriptionPlanSeeder::class,
            PlanSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,
            BusinessSeeder::class,
        ]);
    }

    protected function clearTables(): void
    {
        $tables = [
            'audit_logs',
            'receipts',
            'receipt_settings',
            'loyalty_transactions',
            'customer_interactions',
            'loyalty_programs',
            'stock_transfers',
            'warehouse_stocks',
            'warehouses',
            'traceability_logs',
            'recall_events',
            'batch_lots',
            'insurance_claims',
            'insurance_policies',
            'insurance_companies',
            'sale_details',
            'sales',
            'purchase_details',
            'purchases',
            'stocks',
            'products',
            'parties',
            'plan_subscribes',
            'app_users',
            'businesses',
            'permissions',
            'roles',
            'plans',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // Never truncate a SQL VIEW (e.g. `users` view over `app_users` on Postgres).
            $driver = DB::getDriverName();
            if ($driver === 'pgsql') {
                $isView = DB::selectOne(
                    "SELECT 1 AS is_view FROM pg_views WHERE schemaname = current_schema() AND viewname = ?",
                    [$table]
                );
                if ($isView) {
                    continue;
                }
            }

            DB::table($table)->truncate();
        }
    }
}
