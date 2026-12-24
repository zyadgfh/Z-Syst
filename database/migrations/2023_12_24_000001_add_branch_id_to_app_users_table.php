<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds `branch_id` foreign key to `app_users` right after `branches` is created
 * (2023_12_24_000000), so the final `app_users` schema matches production
 * regardless of whether `2014_10_12_000001` or `2026_11_01_000001` created it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_users') && ! Schema::hasColumn('app_users', 'branch_id')) {
            Schema::table('app_users', function (Blueprint $table) {
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_users') && Schema::hasColumn('app_users', 'branch_id')) {
            Schema::table('app_users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('branch_id');
            });
        }
    }
};
