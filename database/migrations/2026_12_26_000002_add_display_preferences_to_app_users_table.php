<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user display preferences (config/display.php): the language month names
 * are written in, and how money is written.
 *
 * Every column is nullable on purpose. NULL reads as "what the app already
 * does" — the interface language for months, and the default currency row for
 * money — so an existing row keeps rendering exactly as it does today until its
 * owner picks something in Settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            if (! Schema::hasColumn('app_users', 'month_language')) {
                $table->string('month_language', 8)->nullable();
            }

            if (! Schema::hasColumn('app_users', 'currency_code')) {
                $table->string('currency_code', 8)->nullable();
            }

            if (! Schema::hasColumn('app_users', 'currency_symbol')) {
                $table->string('currency_symbol', 16)->nullable();
            }

            if (! Schema::hasColumn('app_users', 'currency_position')) {
                $table->string('currency_position', 8)->nullable();
            }

            if (! Schema::hasColumn('app_users', 'currency_unit')) {
                $table->string('currency_unit', 8)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            foreach (['month_language', 'currency_code', 'currency_symbol', 'currency_position', 'currency_unit'] as $column) {
                if (Schema::hasColumn('app_users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
