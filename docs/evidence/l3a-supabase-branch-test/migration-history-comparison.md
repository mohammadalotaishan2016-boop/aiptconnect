# Production migration history vs repository (read-only comparison, 2026-12-12)

- Production list: `production-migrations-dashboard-raw.txt` (Dashboard → Database → Migrations of `davupzevvsngppcrynoj`, pasted by the user). No SQL or API call was made.
- Repository list: `repo-migrations.tsv` (`backend/supabase/migrations`, commit `490e67e`).
- Method: a local script parsed both lists and compared version and name.

## Result: the histories DO NOT match

| Item | Result |
|---|---|
| Production records supplied | **101** (no duplicates) |
| Repository files | **113** |
| Exact matches (same version and name) | **101** of 101 |
| Same version, different name | none |
| In production, not in the repository | none |
| In the repository, not in production | **12** (below) |
| Gaps inside production's range | none (contiguous from `202608100001` to `202611200006`) |
| Oldest production record | `202608100001 initial_auth` |
| Newest production record | `202611200006 client_invitation_max_devices` |
| `202612090001 t15e_rename_procedures_to_workbook` in production history | **No** |
| `202612120001 l3a_client_laravel_links` in production history | **No** (expected: never applied) |

Repository migrations missing from production's history (all newer than `202611200006`):

| Version | Name | What PROGRESS.md says |
|---|---|---|
| 202611200007 | add_invitation_message | "applied to production" (line 317) |
| 202611200008 | get_tenants_page | Edge Function `clients` calls this RPC; no apply record found |
| 202611200009 | clients_nullable_for_invitation | no record found (makes `clients.phone`, `client_type`, `address`, `country_id` nullable) |
| 202611200010 | invited_client_status_active | no record found |
| 202611210001 | t7_device_sessions_and_metadata | no apply record found |
| 202611210002 | t7_approve_device_rpc | no apply record found |
| 202611210003 | t8c_database_optimizations | no apply record found |
| 202611210004 | t9a_pricing_sheet | no apply record found |
| 202611210005 | materialize_fees | no apply record found ("T11a deploy: Apply migration …" listed under Next) |
| 202611270001 | get_workbook_sheet_rpc | no record found |
| 202612090001 | t15e_rename_procedures_to_workbook | "Applied: by the user in the Supabase SQL Editor on production (2026-12-09 13:00 UTC)" (line 1132) |
| 202612120001 | l3a_client_laravel_links | not applied anywhere (expected) |

## Interpretation

- At least **2 of the 11** non-L3a missing migrations (`202611200007`, `202612090001`) were applied to production **outside the migration history** (SQL Editor). For the other 9, it is unknown from the docs whether they were applied by hand, not applied, or partly applied.
- So **production's real schema probably differs from its recorded history**. A dashboard branch replays only the 101 recorded entries, so it would **lack** every change from the 11 migrations, including those that are live.
- **Direct impact on the L3a branch test:**
  - Without `202611200009`, `clients.country_id` (and `phone`, `client_type`, `address`) stay NOT NULL on the branch. The regression creates companies with `country_id` NULL (a branch has no countries), so it would fail for a reason unrelated to L3a.
  - More importantly, the branch would not represent production.
  - The L3a migration's own prerequisites (`audit_logs.tenant_id` from `202611190007`, `profiles.status` from `202611190003`, `client_memberships` from `202608250006`) are in the recorded history.

## "Unknown" in the Dashboard

"Unknown" appears in the **Inserted at (UTC)** column for every row, including old migrations that are certainly live (for example `initial_auth`).
It most likely means the history row stores **no insertion timestamp**: the history table keeps a version, a name and the statements, and rows written by some tools carry no time.
It is metadata about *when*, not a status. It does **not** mean the migration failed or was not applied. Without a timestamp, the Dashboard cannot show when each entry was recorded.
(Inference: the meaning is not verified against Supabase documentation in this session.)

## Uncertainties

1. **Completeness:** the Dashboard lists newest first. The paste starts at `202611200006`. If rows above it were cut off (scrolling, pagination), they would be exactly the newer ones. The user should confirm that `202611200006` is the first row at the very top of the page.
2. **The schema is unverified:** the history shows what was *recorded*, not what is *live*. Only the schema fingerprint comparison (separate approval) can show which of the 11 changes exist in production.
3. **Name-only comparison:** the migration SQL ("View migration SQL") was not compared with the repository files.

## Status

STOPPED as instructed: the histories do not match. Branch creation and SQL execution are not approved, and nothing further was done.
