<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payment-gated signup: a person who signed in with Google (Supabase GoTrue)
 * has an auth.users row but no app_users row, and no business.
 *
 * They cannot be provisioned automatically — Zyad's rule is that no account
 * exists before the payment is verified. So the request lives here instead:
 * one row per auth user, carrying the details an admin needs to decide, and
 * decided_at/decided_by for the audit trail. app_users is only written when
 * the request is approved.
 *
 * No business_id on purpose: a pending request belongs to no tenant, and a
 * nullable tenant key would be an orphan row for RLS (see
 * SchemaDriftTest::test_business_id_nullability_matches_the_tenant_contract).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscription_requests')) {
            return;
        }

        Schema::create('subscription_requests', function (Blueprint $table) {
            $table->id();
            // auth.users.id — the GoTrue subject, not an app_users id.
            $table->uuid('auth_user_id')->index();
            $table->string('email')->index();
            $table->string('pharmacy_name');
            $table->string('phone', 32);
            // How many branches the plan covers: 1, 2 or 3.
            $table->unsignedTinyInteger('branches')->default(1);
            $table->string('status')->default('pending')->index();
            // Path of the uploaded transfer receipt (public disk), if any.
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->uuid('decided_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_requests');
    }
};
