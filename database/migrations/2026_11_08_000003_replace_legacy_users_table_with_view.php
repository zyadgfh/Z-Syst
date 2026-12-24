<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Legacy integer-keyed `users` table (Path A) is retired: principals live in
 * app_users (uuid, Supabase GoTrue mirror). Tests and older queries still
 * reference `users` by name — expose app_users through a same-named view so
 * reads keep working without a second identity store.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_users')) {
            return;
        }

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            // DROP VIEW errors when `users` is still a table ("users is not a
            // view"); IF EXISTS only forgives a missing object, not a wrong type.
            if ($this->objectType('users') === 'view') {
                DB::statement('DROP VIEW IF EXISTS users CASCADE');
            }

            // A plain DROP TABLE fails while other tables still hold a foreign key
            // to users (blogs_user_id_foreign, sales_user_id_foreign, ...), and those
            // keys cannot survive the table they point at.
            if (Schema::hasTable('users')) {
                DB::statement('DROP TABLE IF EXISTS users CASCADE');
            }
        } elseif ($driver === 'mysql') {
            // On MySQL, DROP VIEW / DROP TABLE depend on object type; check via information_schema.
            $isView = ! empty(DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_" . DB::getDatabaseName() . " = 'users'"));
            if ($isView) {
                DB::statement('DROP VIEW IF EXISTS `users`');
            } else {
                Schema::dropIfExists('users');
            }
        } else {
            // SQLite has no object-type-aware DROP VIEW: dropping a *table* this
            // way raises "use DROP TABLE to delete table users".
            if ($this->objectType('users') === 'view') {
                DB::statement('DROP VIEW IF EXISTS users');
            }
            Schema::dropIfExists('users');
        }

        DB::statement('CREATE VIEW users AS SELECT * FROM app_users');
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql' || $driver === 'sqlite') {
            if ($this->objectType('users') === 'view') {
                DB::statement('DROP VIEW IF EXISTS users');
            }
        } elseif ($driver === 'mysql') {
            $isView = ! empty(DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_" . DB::getDatabaseName() . " = 'users'"));
            if ($isView) {
                DB::statement('DROP VIEW IF EXISTS `users`');
            }
        }
    }

    /**
     * Which object currently answers to $name: 'view', 'table', or null when
     * nothing does. Used so DROP VIEW is only issued against a real view.
     */
    private function objectType(string $name): ?string
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $row = DB::selectOne(
                'select table_type from information_schema.tables where table_schema = current_schema() and table_name = ?',
                [$name]
            );

            if (! $row) {
                return null;
            }

            return str_contains(strtolower((string) $row->table_type), 'view') ? 'view' : 'table';
        }

        if ($driver === 'sqlite') {
            $row = DB::selectOne(
                "select type from sqlite_master where name = ? and type in ('table', 'view')",
                [$name]
            );

            return $row ? (string) $row->type : null;
        }

        return null;
    }
};
