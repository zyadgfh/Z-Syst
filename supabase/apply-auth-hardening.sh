#!/usr/bin/env bash
# =============================================================================
# Z-Syst Supabase (`atvttthrqsybjjwrbiyl`) — One-Command Auth Hardening & Backup
# =============================================================================
# Run this script on your OWN computer (with normal internet access to
# api.supabase.com and *.supabase.co — Arena's sandbox blocks those hosts).
#
# Required env vars (never hardcode secrets in Git):
#   export SUPABASE_ACCESS_TOKEN="sbp_..."          # Supabase Account → Access Tokens
#
# Optional env vars (set to also configure Gmail SMTP on live Supabase Auth):
#   export GMAIL_SMTP_USER="your-account@gmail.com"
#   export GMAIL_SMTP_APP_PASSWORD="xxxxxxxxxxxxxxxx"  # 16-char Google App Password (no spaces)
#   export GMAIL_SENDER_NAME="Z-Syst"
#
# Usage:
#   bash supabase/apply-auth-hardening.sh
# =============================================================================
set -euo pipefail

PROJECT_REF="${SUPABASE_PROJECT_REF:-atvttthrqsybjjwrbiyl}"
API_URL="https://api.supabase.com/v1/projects/${PROJECT_REF}/config/auth"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

# Auto-load local gitignored credentials if present (supabase/.env.local)
if [[ -f "${SCRIPT_DIR}/.env.local" ]]; then
  set -a
  # shellcheck disable=SC1091
  source "${SCRIPT_DIR}/.env.local"
  set +a
fi

if [[ -z "${SUPABASE_ACCESS_TOKEN:-}" ]]; then
  echo "ERROR: SUPABASE_ACCESS_TOKEN is not set."
  echo "Create a token at https://supabase.com/dashboard/account/tokens and export SUPABASE_ACCESS_TOKEN=\"sbp_...\""
  exit 1
fi

echo "==> 1. Applying password hardening (HIBP=true, password_min_length=8) to ${PROJECT_REF}..."
PAYLOAD='{"password_hibp_enabled": true, "password_min_length": 8}'

if [[ -n "${GMAIL_SMTP_USER:-}" && -n "${GMAIL_SMTP_APP_PASSWORD:-}" ]]; then
  SENDER_NAME="${GMAIL_SENDER_NAME:-Z-Syst}"
  echo "==> Adding Gmail SMTP (${GMAIL_SMTP_USER}) to Auth config payload..."
  PAYLOAD=$(python3 - <<PY
import json, os
print(json.dumps({
    "password_hibp_enabled": True,
    "password_min_length": 8,
    "smtp_host": "smtp.gmail.com",
    "smtp_port": "587",
    "smtp_user": os.environ["GMAIL_SMTP_USER"],
    "smtp_pass": os.environ["GMAIL_SMTP_APP_PASSWORD"].replace(" ", ""),
    "smtp_admin_email": os.environ["GMAIL_SMTP_USER"],
    "smtp_sender_name": os.environ.get("GMAIL_SENDER_NAME", "Z-Syst"),
    "rate_limit_email_sent": 30
}))
PY
)
fi

curl -fsS -X PATCH "${API_URL}" \
  -H "Authorization: Bearer ${SUPABASE_ACCESS_TOKEN}" \
  -H "Content-Type: application/json" \
  -d "${PAYLOAD}" > /dev/null
echo "OK: Auth config updated on ${PROJECT_REF}."

echo "==> 2. Verifying live Auth config..."
curl -fsS "${API_URL}" \
  -H "Authorization: Bearer ${SUPABASE_ACCESS_TOKEN}" | python3 - <<'PY'
import json, sys
cfg = json.load(sys.stdin)
for k in [
    "site_url", "uri_allow_list", "disable_signup", "mailer_autoconfirm",
    "password_hibp_enabled", "password_min_length",
    "smtp_host", "smtp_port", "smtp_admin_email",
    "smtp_sender_name", "rate_limit_email_sent"
]:
    print(f"  {k}: {cfg.get(k)}")
PY

echo "==> 3. Downloading Edge Function 'z-syst-api' source into supabase/functions/z-syst-api/..."
if command -v npx >/dev/null 2>&1; then
  ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
  cd "${ROOT_DIR}"
  npx -y supabase functions download z-syst-api --project-ref "${PROJECT_REF}" || \
    echo "WARN: supabase functions download failed — check login/permissions."
  if [[ -f "supabase/functions/z-syst-api/index.ts" ]]; then
    echo "OK: Downloaded supabase/functions/z-syst-api/index.ts"
    sha256sum supabase/functions/z-syst-api/index.ts 2>/dev/null || shasum -a 256 supabase/functions/z-syst-api/index.ts
  fi
else
  echo "WARN: npx not found — install Node.js or download z-syst-api from Supabase Dashboard."
fi
