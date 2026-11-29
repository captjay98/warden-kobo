# Fix 10 (server): unseen-tenant extension, arrival confirmation and evidence, 5-year horizon

## NOT DONE

- Flutter side (arrival question, Keys received button, evidence picker, 1825-day date picker, hold warning): not touched, listed below.
- Live :8210 behaviour not exercised end to end; only the migration was applied to the dev database `wk_dev_mai_gida` (it was the cause of the 500 on `tenant_seen_at`).
- One pre-existing failure left alone: `SecurityAuditTest` on `mobile/lib/core/config/app_config.dart`.
- No push.

Server only (`mai-gida/`). No package change, no mobile edit, no push. Tests: `tests/Feature/Fix10ServerTest.php` (12 tests, 394 assertions).

## Deviations first

1. **Inbox kind is `arrival_ask`, not `arrival_notice`.** `sms_messages.kind` is `varchar(12)`, owned by the package, so `arrival_notice` (14 chars) is refused by Postgres. The notice text key is still `arrival_notice`; only the `kind` field the client filters on is `arrival_ask`.
2. **Arrival notice is a new notice, separate from the existing `arrival` ("Keys ready") notice.** Both reach the tenant.
3. **`arrival_confirmed_by_tenant` and `tenant_keys_received_at` carry the same timestamp** (the brief named the first; the second is what the POST returns).
4. **Opening the codes (Test the keys) also records Keys received and `tenant_seen_at`**, as the brief allowed ("opens Test the keys").
5. **Silent extension runs at the last reminder percent** (`max(reminder_percents)`, 95), whether or not that point is new, so turning the config on later still applies.
6. **The 72 h extension and the tenant's own 48 h are independent**: each once, so up to 120 h on top of the original end. Both are `moveDeadline` calls (later only, kind `pickup`).
7. **The extension notice replaces the normal 95 % reminder** for that run (tenant gets "No response from you…", not both).
8. **Pre-existing failure, not mine:** `SecurityAuditTest > the Flutter app talks to one configured API base only` fails on `mobile/lib/core/config/app_config.dart` (committed in 8b5c920: `https://sandbox.example.invalid`, `https://your-host`). Mobile is out of my scope, left untouched.
9. Arrival evidence is stored only with the **first** arrival (a repeat `keys-ready` does not replace it).
10. **Not done:** live :8210 server check, Flutter side. `hold_months_estimate` is an estimate, not a gate.

## Config keys

| Key | Default | Meaning |
|---|---|---|
| `escrow.rent_windows.silent_extend_hours` | `72` | hours added once for a silent tenant |
| `escrow.rent_windows.silent_extend_max` | `1` | how many times; `0` switches it off |
| `mai-gida.lettings.max_start_days` (env `MAIGIDA_MAX_START_DAYS`) | `1825` | latest tenancy start, days from today (Lagos) |

Existing, unchanged: `escrow.rent_windows.extend_hours` 48 (tenant's own, once), `reminder_percents` [50,80,95], `mai-gida.payments.account_hours` 24, `warden-kobo.draft_ttl_hours` 336.

## Migration `2026_11_29_120000_tenant_engagement_and_arrival_evidence` (table `lettings`)

`tenant_seen_at`, `window_auto_extended_at`, `window_auto_extensions` (default 0), `tenant_keys_received_at`, `arrival_media_key`, `arrival_media_purpose`, `arrival_media_kind`, `arrival_media_at`, `dispute_arrival_unconfirmed` (nullable bool).

## 1. Offline tenant

- `tenant_seen_at` is set (once, only after `keys_ready_at`) by the tenant's own authenticated: `GET /lettings/{ref}`, `POST /lettings/{ref}/codes/reveal`, `GET /inbox` (whole inbox, or filtered to `arrival` / `arrival_ask`, when a delivered keys notice exists), `POST keys-received`. Landlord, carrier and resolver reads never count.
- `maigida:window-reminders` (`RentWindowService::sendReminders`): at >= 95 % of a running **pickup** window, if `tenant_seen_at` is null and `window_auto_extensions < silent_extend_max`, call `Escrow::moveDeadline(deal, 'pickup', end + 72 h)` once (row-locked), set `window_auto_extended_at`, increment `window_auto_extensions`, notify tenant and carrier (`agent_user_id`).
- Money rules unchanged: silence to the extended end still auto-releases to the landlord (tested through `DeadlineSweeper`).

Inbox notices (kind `window`):
- Tenant: "No response from you for MG-… so the key test window was extended once, to 6 Jan 2027, 12:00 AM. Open the letting and test the keys, or report a problem. If you do nothing by then, the rent is paid to the landlord."
- Carrier: "No response from the tenant for MG-… so the key test window was extended once, to …. Ask the tenant to open the app."

Window JSON is unchanged (`window.ends_at` moves; `window.extended` still refers to the tenant's own 48 h).

## 2. False arrival

`POST /api/v1/lettings/{ref}/keys-ready` (same actors as before) now accepts optional:

```json
{ "media_key": "media/arrival_photo/12/ab12….jpg", "media_purpose": "arrival_photo" }
```
`media_purpose` is `arrival_photo` (photo, 10 MB max) or `live_video` (video). The key must be the caller's own unattached upload of that purpose and matching kind, else 422 on `media_key`. `lat` / `lng` are refused (422): no GPS. Media upload purpose list gained `arrival_photo`.

On arrival the tenant gets an inbox notice, `kind: "arrival_ask"`, title "Did the keys get handed over?", body "The keys for MG-… are marked ready. Did the keys get handed over? If not, report a problem now."

`POST /api/v1/lettings/{ref}/keys-received` (tenant only; 403 for others; 422 `not_arrived` before keys are ready; idempotent; no deal state change):
```json
{ "data": { "tenant_keys_received_at": "2026-12-01T10:05:00.000000Z" } }
```

Letting JSON (list and detail): `"tenant_keys_received_at": null|iso`, `"arrival_confirmed_by_tenant": null|iso` (same value).
Detail only (`GET /lettings/{ref}`), for every party and the resolver:
```json
"arrival": {
  "confirmed_by_tenant_at": null,
  "evidence": { "kind": "photo", "purpose": "arrival_photo", "url": "https://…/api/v1/media/57?signature=…", "at": "2026-12-01T10:00:00+01:00" }
}
```
(`arrival` is null before keys are ready; `evidence` is null when none was attached; the stored key is never returned.) The signed media route now also serves exactly the file named by a letting's `arrival_media_key` (no other live video).

Dispute block for the **resolver only** (`data.dispute`, state `disputed_pending_resolution`): `"arrival_unconfirmed": true|false` (true when the dispute opened before `tenant_keys_received_at`), `"arrival_evidence_kind": "photo"|"video"|null`. The tenant and other parties do not get these. The resolver's AI timeline summary adds "The person who confirmed the keys attached a photo/video." and, on the dispute line, "The tenant had not yet confirmed receiving the keys." (still 3 lines).

## 3. Date horizon

- Where: the server had no 2-year rule (`tenancy_start_date` was only `required|date`); it now has `CreateLettingRequest::checkStartWindow`. The 2-year limit is the client: `mai-gida/mobile/lib/features/lettings/presentation/agent_draft_screen.dart:172`, `lastDate: now.add(const Duration(days: 365 * 2))`. Flutter must raise it to 1825 days (not touched).
- `hold_months_estimate` (int, on list and detail): `round((tenancy_start - held_from) / 30.4375 days)`, minimum 0. `held_from` = day the deal began once funded; before payment, the earlier of now + 24 h (account life) and drafted + 336 h (deed life). Never gates payment.
- Double-letting guard: still refuses overlaps (`DOUBLE_LETTING` on landlord-lock), tested for a 2030 start.

## Timeline rows (`data.timeline`, detail)

| `event_key` | actor | label |
|---|---|---|
| `window_auto_extended` | system | No response from the tenant: the window was extended once |
| `keys_received` | tenant | Tenant confirmed the keys were handed over |
| `arrival_evidence` | agent | Keys confirmed with a photo / video |

## Flutter work needed

- Tenant, after arrival: show the arrival question "Did the keys get handed over? If not, report a problem now." with two actions: **Keys received** (`POST keys-received`) and **Report a problem** (existing dispute). Hide it once `arrival_confirmed_by_tenant` is set. Inbox kind `arrival_ask` needs a title/icon.
- Carrier: optional evidence picker on "Keys are here": photo (upload with purpose `arrival_photo`) or live video (`live_video`), then send `media_key` + `media_purpose`; no location.
- Show `arrival.evidence` (via `url`) to the tenant and resolver; resolver screen shows an "Tenant had not confirmed the keys" flag from `dispute.arrival_unconfirmed`.
- Window screen: after an automatic extension the new end shows in `window.ends_at`; mention it from the timeline row.
- Date picker: `lastDate` = today + 1825 days (use the server message on 422); warn on `hold_months_estimate >= 1`: "The rent will be held for about N months".

## Tests

Full mai-gida Pest on `wk_mai_gida_fix10`: 292 passed, 1 failed (4538 assertions), the failure being the pre-existing mobile config test (deviation 8). Fix 5's query-count test needed `LettingPrimer` to prime `now` and `created_raw`.
