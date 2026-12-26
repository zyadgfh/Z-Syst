<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user admin theme (config/themes.php).
 *
 * Nullable on purpose: every existing row keeps NULL, which reads as "the
 * default theme", so nothing changes for anyone until they pick a skin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            if (! Schema::hasColumn('app_users', 'theme')) {
                $table->string('theme', 32)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            if (Schema::hasColumn('app_users', 'theme')) {
                $table->dropColumn('theme');
            }
        });
    }
};
