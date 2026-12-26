-- =============================================================================
-- Z-Syst: per-user admin theme (config/themes.php)
-- =============================================================================
-- Mirrors `database/migrations/2026_12_26_000001_add_theme_to_app_users_table.php`.
-- NOT applied to the production Supabase project by the agent that wrote it:
-- production changes go through the owner. Run it there when the feature ships.
-- Idempotent: safe to re-run. NULL means "the default theme", so existing rows
-- keep behaving exactly as they do today.

ALTER TABLE public.app_users
    ADD COLUMN IF NOT EXISTS theme VARCHAR(32) NULL;

COMMENT ON COLUMN public.app_users.theme IS
    'Admin skin chosen by this user; NULL = config/themes.php default. Presentation only.';
