# Supabase Edge Function: `z-syst-api` (Live Metadata & Backup Guide)

## Live Deployment Metadata (`Z-Syst` / `atvttthrqsybjjwrbiyl`)

Verified directly from the live Supabase project `Z-Syst` via `list_edge_functions` and `get_edge_function` on `2026-12-24`:

| Field | Live Value |
|---|---|
| Project ref | `atvttthrqsybjjwrbiyl` (`Z-Syst`, `eu-central-1`) |
| Function ID | `2bf418a8-54ee-49f4-9918-25143e57c966` |
| Slug / Name | `z-syst-api` |
| Status | `ACTIVE` |
| Version | `5` |
| `verify_jwt` | `true` |
| Created (UTC) | `2026-09-19T09:58:57.512Z` |
| Updated (UTC) | `2026-10-19T21:51:47.332Z` |
| Entrypoint path | `file:///tmp/user_fn_atvttthrqsybjjwrbiyl_2bf418a8-54ee-49f4-9918-25143e57c966_2/source/index.ts` |
| Import map path | `file:///tmp/user_fn_atvttthrqsybjjwrbiyl_2bf418a8-54ee-49f4-9918-25143e57c966_2/source/deno.json` |
| `ezbr_sha256` | `96b0bf2a1b55a1be31d747e0d0c826ece14d4c927940c4c37c5fe528e4764fb3` |
| Bundle format | Compiled `ESZIP2.3` (binary archive returned by Management API) |

### Runtime Dependencies Present in Deployed ESZIP Bundle
- `jsr:@supabase/supabase-js@2` (`2.116.0`)
- `jsr:@supabase/functions-js/edge-runtime.d.ts` (`2.116.0`)
- `npm:@supabase/auth-js@2.116.0`
- `npm:@supabase/functions-js@2.116.0`
- `npm:@supabase/postgrest-js@2.116.0`
- `npm:@supabase/realtime-js@2.116.0`
- `npm:@supabase/storage-js@2.116.0`

## Why `index.ts` Is Not Yet Committed Here

Supabase's Management API (`GET /v1/projects/{ref}/functions/z-syst-api/body`) serves the **compiled binary ESZIP 2.3 archive**, not raw TypeScript source, and the original TypeScript file does not exist anywhere in Git history. No placeholder/fabricated code has been placed in `index.ts` to avoid corrupting the backup.

## How to Download the Exact Original `source/index.ts`

Choose either method from your own machine (no secrets needed in chat):

### Option A — Supabase CLI (fastest)
```bash
npx supabase login
npx supabase functions download z-syst-api --project-ref atvttthrqsybjjwrbiyl
```
This creates `supabase/functions/z-syst-api/index.ts` (and `deno.json` if present) directly in this folder.

### Option B — Supabase Dashboard (copy & paste)
1. Open `https://supabase.com/dashboard/project/atvttthrqsybjjwrbiyl/functions`
2. Click **`z-syst-api`** → open the **`Code`** tab (`source/index.ts` and `source/deno.json`)
3. Copy their contents into:
   - `supabase/functions/z-syst-api/index.ts`
   - `supabase/functions/z-syst-api/deno.json`
