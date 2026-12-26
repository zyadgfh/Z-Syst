-- =============================================================================
-- Z-Syst: per-user display preferences (config/display.php)
-- =============================================================================
-- Mirrors `database/migrations/2026_12_26_000002_add_display_preferences_to_app_users_table.php`.
-- NOT applied to the production Supabase project by the agent that wrote it:
-- production changes go through the owner. Run it there when the feature ships.
-- Idempotent: safe to re-run.
--
-- Every column is NULL by default and NULL means "what the app already does":
-- the interface language for month names, and the default currency row for
-- money. Existing rows therefore keep rendering exactly as they do today.
--
--   month_language     'ar' | 'en' | NULL (follow the interface language)
--   currency_code      preset code from config/display.php, e.g. 'EGP'
--   currency_symbol    the symbol stored with the choice, e.g. 'ج.م'
--   currency_position  'left' | 'right' — side of the amount the unit sits on
--   currency_unit      'symbol' | 'code' — ج.م or EGP

ALTER TABLE public.app_users
    ADD COLUMN IF NOT EXISTS month_language VARCHAR(8) NULL,
    ADD COLUMN IF NOT EXISTS currency_code VARCHAR(8) NULL,
    ADD COLUMN IF NOT EXISTS currency_symbol VARCHAR(16) NULL,
    ADD COLUMN IF NOT EXISTS currency_position VARCHAR(8) NULL,
    ADD COLUMN IF NOT EXISTS currency_unit VARCHAR(8) NULL;

COMMENT ON COLUMN public.app_users.month_language IS
    'Month-name language chosen by this user; NULL = the interface language. Presentation only.';

COMMENT ON COLUMN public.app_users.currency_code IS
    'Currency code this user reads amounts in; NULL = the default currency. Presentation only: amounts are not converted.';

COMMENT ON COLUMN public.app_users.currency_symbol IS
    'Symbol stored with currency_code, e.g. ج.م. Presentation only.';

COMMENT ON COLUMN public.app_users.currency_position IS
    'left or right: which side of the amount the unit sits on. NULL = the currency default.';

COMMENT ON COLUMN public.app_users.currency_unit IS
    'symbol or code: write ج.م or EGP. NULL = symbol, which is what the app did before this setting.';
