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
            DB::statement('DROP VIEW IF EXISTS users CASCADE');
            Schema::dropIfExists('users');
        } elseif ($driver === 'mysql') {
            // On MySQL, DROP VIEW / DROP TABLE depend on object type; check via information_schema.
            $isView = ! empty(DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_" . DB::getDatabaseName() . " = 'users'"));
            if ($isView) {
                DB::statement('DROP VIEW IF EXISTS `users`');
            } else {
                Schema::dropIfExists('users');
            }
        } else {
            DB::statement('DROP VIEW IF EXISTS users');
            Schema::dropIfExists('users');
        }

        DB::statement('CREATE VIEW users AS SELECT * FROM app_users');
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql' || $driver === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS users');
        } elseif ($driver === 'mysql') {
            $isView = ! empty(DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_" . DB::getDatabaseName() . " = 'users'"));
            if ($isView) {
                DB::statement('DROP VIEW IF EXISTS `users`');
            }
        }
    }
};
