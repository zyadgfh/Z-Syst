-- =============================================================================
-- Z-Syst Live Parity: Sync missing Laravel columns, storage bucket & ledger
-- =============================================================================
-- Applied to live Supabase project `Z-Syst` (`atvttthrqsybjjwrbiyl`) on 2026-12-24
-- via Supabase migrations `sync_missing_laravel_columns_and_migration_ledger`
-- and `seed_platform_reference_data`. Idempotent: safe to re-run.

ALTER TABLE public.auto_order_suggestions
    ADD COLUMN IF NOT EXISTS min_stock_level NUMERIC(12,2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS max_stock_level NUMERIC(12,2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS enabled BOOLEAN NOT NULL DEFAULT TRUE;

ALTER TABLE public.goods_received_notes
    ADD COLUMN IF NOT EXISTS verified_by UUID NULL;

DO $$ BEGIN
    ALTER TABLE public.goods_received_notes
        ADD CONSTRAINT goods_received_notes_verified_by_foreign
        FOREIGN KEY (verified_by) REFERENCES public.app_users(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

ALTER TABLE public.prescriptions
    ADD COLUMN IF NOT EXISTS reviewed_by UUID NULL;

DO $$ BEGIN
    ALTER TABLE public.prescriptions
        ADD CONSTRAINT prescriptions_reviewed_by_foreign
        FOREIGN KEY (reviewed_by) REFERENCES public.app_users(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

ALTER TABLE public.purchase_orders
    ADD COLUMN IF NOT EXISTS approved_by UUID NULL,
    ADD COLUMN IF NOT EXISTS rejected_by UUID NULL;

DO $$ BEGIN
    ALTER TABLE public.purchase_orders
        ADD CONSTRAINT purchase_orders_approved_by_foreign
        FOREIGN KEY (approved_by) REFERENCES public.app_users(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

DO $$ BEGIN
    ALTER TABLE public.purchase_orders
        ADD CONSTRAINT purchase_orders_rejected_by_foreign
        FOREIGN KEY (rejected_by) REFERENCES public.app_users(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

CREATE INDEX IF NOT EXISTS purchase_orders_approved_by_idx ON public.purchase_orders (approved_by);
CREATE INDEX IF NOT EXISTS purchase_orders_rejected_by_idx ON public.purchase_orders (rejected_by);

ALTER TABLE public.traceability_logs
    ADD COLUMN IF NOT EXISTS user_id UUID NULL;

DO $$ BEGIN
    ALTER TABLE public.traceability_logs
        ADD CONSTRAINT traceability_logs_user_id_foreign
        FOREIGN KEY (user_id) REFERENCES public.app_users(id) ON DELETE SET NULL;
EXCEPTION WHEN duplicate_object THEN NULL; END $$;

ALTER TABLE public.languages
    ADD COLUMN IF NOT EXISTS code TEXT NULL;

INSERT INTO storage.buckets (id, name, public, file_size_limit, allowed_mime_types)
VALUES ('backups', 'backups', false, 52428800, ARRAY['application/sql', 'application/zip', 'application/octet-stream'])
ON CONFLICT (id) DO NOTHING;

INSERT INTO public.migrations (migration, batch)
SELECT m.name, b.max_batch
FROM (VALUES
    ('2014_10_12_000001_create_app_users_table'),
    ('2023_12_24_000001_add_branch_id_to_app_users_table'),
    ('2026_11_12_000001_enforce_tenant_ownership_on_business_id')
) AS m(name)
CROSS JOIN (SELECT COALESCE(MAX(batch), 1) AS max_batch FROM public.migrations) AS b
WHERE NOT EXISTS (
    SELECT 1 FROM public.migrations pm WHERE pm.migration = m.name
);

-- Platform-level reference seed (no tenant/user data fabricated)
INSERT INTO public.languages (name, code, icon, status, created_at, updated_at)
SELECT v.name, v.code, v.icon, v.status, now(), now()
FROM (VALUES
    ('العربية', 'ar', NULL::text, true),
    ('English', 'en', NULL::text, true),
    ('Français', 'fr', NULL::text, false),
    ('Deutsch', 'de', NULL::text, false)
) AS v(name, code, icon, status)
WHERE NOT EXISTS (SELECT 1 FROM public.languages l WHERE l.code = v.code);

INSERT INTO public.currencies (name, country_name, code, symbol, rate, position, status, is_default, created_at, updated_at)
SELECT v.name, v.country_name, v.code, v.symbol, v.rate, v.position, v.status, v.is_default, now(), now()
FROM (VALUES
    ('جنيه مصري', 'Egypt', 'EGP', 'ج.م', 1.0::numeric, 'right', true, true),
    ('US Dollar', 'United States', 'USD', '$', 0.02::numeric, 'left', true, false),
    ('Euro', 'European Union', 'EUR', '€', 0.018::numeric, 'left', true, false)
) AS v(name, country_name, code, symbol, rate, position, status, is_default)
WHERE NOT EXISTS (SELECT 1 FROM public.currencies c WHERE c.code = v.code);

INSERT INTO public.business_categories (name, description, icon, status, created_at, updated_at)
SELECT v.name, v.description, NULL::text, true, now(), now()
FROM (VALUES
    ('Pharmacy Store', 'Retail pharmacy for medicines and healthcare products.'),
    ('Medical Supply Store', 'Store for medical equipment and supplies.'),
    ('Health & Wellness Store', 'Store for vitamins, supplements, and health products.'),
    ('Cosmetic & Beauty Store', 'Store for skincare, cosmetics, and beauty products.'),
    ('Home Care Store', 'Store offering home healthcare products and essentials.'),
    ('Diagnostic Center', 'Center for diagnostic and lab tests.'),
    ('Herbal & Natural Store', 'Store for herbal and natural healthcare products.'),
    ('Pet Pharmacy', 'Store for pet medications and healthcare products.')
) AS v(name, description)
WHERE NOT EXISTS (SELECT 1 FROM public.business_categories bc WHERE bc.name = v.name);

INSERT INTO public.gateways (name, code, currency_id, mode, status, is_manual, charge, image, data, manual_data, accept_img, namespace, phone_required, instructions, created_at, updated_at)
SELECT v.name, v.code, (SELECT id FROM public.currencies WHERE code = 'EGP' LIMIT 1), '1', v.status, v.is_manual, 0, NULL, '[]',
       v.manual_data::jsonb, v.accept_img, v.namespace, v.phone_required, v.instructions, now(), now()
FROM (VALUES
    ('Manual', 'manual', true, true, '{"label":["Bank Name","Transaction ID"],"is_required":["1","1"]}', true, NULL::text, 0, NULL::text),
    ('Vodafone Cash', 'vodafone_cash', false, false, '[]', false, 'App\Library\VodafoneCash', 1, 'Transfer money to Vodafone Cash number'),
    ('Orange Cash', 'orange_cash', false, false, '[]', false, 'App\Library\OrangeCash', 1, 'Transfer money to Orange Cash number'),
    ('InstaPay', 'instapay', false, false, '[]', false, 'App\Library\InstaPay', 1, 'Transfer money to InstaPay ID'),
    ('Bank Card', 'bank_card', false, false, '[]', false, 'App\Library\BankCard', 0, 'Transfer money to bank account'),
    ('Fawry', 'fawry', false, false, '[]', false, 'App\Library\Fawry', 0, 'Pay using Fawry code'),
    ('Cash Payment', 'cash_payment', false, false, '[]', false, 'App\Library\CashPayment', 0, 'Pay cash at branch')
) AS v(name, code, status, is_manual, manual_data, accept_img, namespace, phone_required, instructions)
WHERE NOT EXISTS (SELECT 1 FROM public.gateways g WHERE g.name = v.name);

INSERT INTO public.options (key, value, status, created_at, updated_at)
SELECT 'general',
       '{"title":"Z-Syst Pharmacy","copy_right":"© 2026 Z-Syst, all rights reserved.","admin_footer_text":"Z-Syst","admin_footer_link_text":"Z-Syst","admin_footer_link":"https://z-syst.com/","favicon":"assets/images/logo/favicon.png","admin_logo":"assets/images/logo/logo.png","frontend_logo":"assets/images/logo/logo.png"}',
       true, now(), now()
WHERE NOT EXISTS (SELECT 1 FROM public.options o WHERE o.key = 'general');
