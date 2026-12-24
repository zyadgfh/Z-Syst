<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ensures `app_users` exists before early domain migrations (starting 2023-12-24)
 * declare foreign keys referencing `app_users.id` (uuid).
 *
 * Guarded with `Schema::hasTable('app_users')` so existing production databases
 * where `app_users` was already created by `2026_11_01_000001` skip safely.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_users')) {
            return;
        }

        Schema::create('app_users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('role')->default('staff')->index();
            $table->string('phone')->nullable();
            $table->string('image')->nullable();
            $table->string('lang')->nullable();
            $table->string('status')->default('active')->index();
            $table->json('visibility')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_users');
    }
};
