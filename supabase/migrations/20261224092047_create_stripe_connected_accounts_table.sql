-- =============================================================================
-- Z-Syst Schema Parity: Create `stripe_connected_accounts` table in public schema
-- =============================================================================
-- Mirrors `database/migrations/2026_11_16_000001_create_stripe_connected_accounts_table.php`.
-- Applied to live Supabase project `Z-Syst` (`atvttthrqsybjjwrbiyl`) on 2026-12-24
-- via Supabase migration `create_stripe_connected_accounts_table`.
-- Idempotent: safe to re-run.

CREATE TABLE IF NOT EXISTS public.stripe_connected_accounts (
    id BIGSERIAL PRIMARY KEY,
    user_id UUID NULL REFERENCES public.app_users(id) ON DELETE SET NULL,
    business_id BIGINT NULL REFERENCES public.businesses(id) ON DELETE SET NULL,
    stripe_account_id VARCHAR(255) NOT NULL UNIQUE,
    display_name VARCHAR(255) NOT NULL,
    contact_email VARCHAR(255) NOT NULL,
    stripe_subscription_id VARCHAR(255) NULL,
    subscription_status VARCHAR(255) NULL,
    subscription_price_id VARCHAR(255) NULL,
    subscription_quantity INTEGER NULL,
    cancel_at_period_end BOOLEAN NOT NULL DEFAULT FALSE,
    pause_collection_behavior VARCHAR(255) NULL,
    pause_collection_resumes_at TIMESTAMP NULL,
    default_payment_method_id VARCHAR(255) NULL,
    tax_ids JSONB NULL,
    billing_metadata JSONB NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL
);

CREATE INDEX IF NOT EXISTS stripe_connected_accounts_stripe_subscription_id_idx
    ON public.stripe_connected_accounts (stripe_subscription_id);

CREATE INDEX IF NOT EXISTS stripe_connected_accounts_user_id_created_at_idx
    ON public.stripe_connected_accounts (user_id, created_at);

ALTER TABLE public.stripe_connected_accounts ENABLE ROW LEVEL SECURITY;

REVOKE ALL ON public.stripe_connected_accounts FROM anon;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.stripe_connected_accounts TO authenticated;

DO $$ BEGIN
    CREATE POLICY stripe_connected_accounts_select_own ON public.stripe_connected_accounts
        FOR SELECT TO authenticated
        USING (
            (user_id = (SELECT auth.uid()))
            OR (business_id IS NOT NULL AND business_id = (SELECT private.current_business_id()))
        );
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE POLICY stripe_connected_accounts_insert_own ON public.stripe_connected_accounts
        FOR INSERT TO authenticated
        WITH CHECK (
            (user_id = (SELECT auth.uid()))
            OR (business_id IS NOT NULL AND business_id = (SELECT private.current_business_id()))
        );
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE POLICY stripe_connected_accounts_update_own ON public.stripe_connected_accounts
        FOR UPDATE TO authenticated
        USING (
            (user_id = (SELECT auth.uid()))
            OR (business_id IS NOT NULL AND business_id = (SELECT private.current_business_id()))
        )
        WITH CHECK (
            (user_id = (SELECT auth.uid()))
            OR (business_id IS NOT NULL AND business_id = (SELECT private.current_business_id()))
        );
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    CREATE POLICY stripe_connected_accounts_delete_own ON public.stripe_connected_accounts
        FOR DELETE TO authenticated
        USING (
            (user_id = (SELECT auth.uid()))
            OR (business_id IS NOT NULL AND business_id = (SELECT private.current_business_id()))
        );
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

INSERT INTO public.migrations (migration, batch)
SELECT '2026_11_16_000001_create_stripe_connected_accounts_table', COALESCE(MAX(batch), 1)
FROM public.migrations
WHERE NOT EXISTS (
    SELECT 1 FROM public.migrations WHERE migration = '2026_11_16_000001_create_stripe_connected_accounts_table'
);
