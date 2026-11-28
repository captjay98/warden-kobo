# Web API fields (server)

Server only (`mai-gida/app`, `routes`, `database`, `tests/Feature`). No package change, `mai-gida/mobile` untouched. Test database `wk_mg_webapi_mai_gida`, `TMPDIR` `.tmp`. Full mai-gida Pest run: **243 passed (3593 assertions)**, 17 of them new (`tests/Feature/WebApiFieldsTest.php`). Local commit, unpushed. Kiro has not verified these claims.

All responses use the usual envelope `{"ok": true, "data": ..., "meta": {"workspace": "sandbox"}}`. Errors: `{"ok": false, "error": {"code": "VALIDATION_ERROR", "message": ..., "fields": {"<field>": ["..."]}}}`. Money is integer kobo (`*_minor`) plus a display string (`*_display`).

## Deviations (read first)

1. **Unknown fields are refused by name (422, `error.fields.<name>`) on the new and changed endpoints, except `GET /states`.** Applies to `/today`, `/lettings`, `/listings` (Explore), `/listings/check`, `/inbox`. `GET /states` still ignores stray query fields, because `Fix5ServerTest` pins that (`?state=LA&limit=3` must return 200). Only `include` is validated there (`counts`, else 422). The mobile app sends only `page` to `/inbox` and only `state, city, bedrooms, max_total_year_one_minor, verified_only` to `/listings`, all still accepted.
2. **`GET /lettings` returns every letting when neither `page` nor `per_page` is sent** (same as before), so the phone app is unaffected. Sending either turns paging on (`per_page` default 50, max 100).
3. **Estate is the listing's `neighborhood`** (null when the listing has none). No new column.
4. **Funding has no escrow event.** The approval gate posts the hold without writing an event the package reader returns, so the timeline shows a `funded` row built from the deal's start time (actor tenant). All other deal rows come from the package's public `DealEvents::forDeal`. Event `meta` is never returned.
5. **`source_bank_last4` needed a column.** New migration `2026_11_28_210000_transfer_receipt_source_bank.php` adds nullable `transfer_receipts.source_bank_last4`. It is filled from `data.authorization.sender_bank_account_number` in the Paystack notice (last four digits only). The sandbox simulator does not send that field, so in the sandbox it is null unless a test or caller adds it. Only the tenant sees it; landlord, agent and resolver get null.
6. **`extend_window` is a second card, my reading.** `next_action` has no "extend" step, and only the tenant can extend. The board adds an `extend_window` card for the tenant when the key-test window is running, the one extension is unused and 24 hours or fewer remain (`LettingBoard::EXTEND_WITHIN_HOURS`). The same letting also shows its `test_keys` card. The mock's "Agent: Extend or remind" card is not possible: the server only lets the tenant extend, and there is no reminder endpoint.
7. **`dispatched` for the agent maps to `mark_keys_ready`.** The agent's "Hand over keys" step is the keys-ready call (`POST /lettings/{ref}/keys-ready`). The landlord's "Mark keys ready" in `funded` is `flat-ready`. Both use the kind `mark_keys_ready`, as the label the app already shows.
8. **Pre-existing test edited:** `Fix6bServerTest` "every next_action label fits a 390 px chip" parsed labels with `=> '...'`. `LettingNextAction` now returns `[label, kind]` pairs, so the regex there matches `['label', 'kind']`. Same assertion, same labels.
9. **Live check rate limit:** `throttle:60,1` per user (the other check endpoint, `/quotes/check`, has only the global 120/min). Typing in the form needs room.
10. **Live check takes whole naira only** (kobo multiple of 100), because the audit reads naira. A non-multiple is a 422.
11. **Inbox `kind` filter reads without marking everything read.** Without `kind` the response is the package page, unchanged (it marks all unread read). With `kind` only the notices shown are marked read. `unread_count` is the count when the request arrived, before marking. `kind` is checked by shape (`[a-z_]{1,32}`), not against a list, because the package writes the kinds. A filter on an unknown kind returns an empty list.
12. **External listings now carry `listed_by` (role `external`, name = source) and `landlord: null`** on every card. Before, those keys were absent. Owned listings now carry the keys on every card, not only on the single read.
13. **Filters run in memory** over the member's own lettings (`shortcut:` comment in `LettingBoard`). Fine for hundreds, move to SQL if one member can hold thousands.

## 1. `GET /api/v1/today`

No parameters. Reads only. Nothing on it pays, locks or releases.

Visibility: the caller's own lettings (tenant, landlord, agent), disputed lettings for a resolver, and pending agent invites addressed to the caller's phone. A stranger gets `items: []`.

Order: closest `due_at` first, cards without a deadline last; ties by kind (`resolve_dispute`, `extend_window`, `enter_code`, `test_keys`, `pay_rest`, `lock_bank`, `mark_keys_ready`, `accept_invite`), then ref.

Kinds and who gets them:

| kind | who | when | `due_at` | `amount_display` |
|---|---|---|---|---|
| `lock_bank` | landlord | deed drafted, not locked | null | total hold |
| `pay_rest` | tenant | locked and unpaid, or part paid | account closing time (null before checkout) | amount still to send |
| `mark_keys_ready` | landlord (funded), agent (dispatched) | | deal deadline | total hold |
| `test_keys` | tenant | arrived | deal deadline | total hold |
| `extend_window` | tenant | arrived, extension unused, 24 h or less left | deal deadline | total hold |
| `enter_code` | agent | arrived | deal deadline | total hold |
| `resolve_dispute` | resolver | disputed | deal deadline or null | total hold |
| `accept_invite` | invited agent | open invite | invite expiry | null |

```json
{
  "ok": true,
  "data": {
    "items": [
      {"letting_ref": "MG-KD-8E9AC4", "title": "3-bed flat, Admiralty Way", "kind": "pay_rest", "label": "Send rest by transfer", "due_at": "2026-11-29T10:12:00+01:00", "amount_display": "₦1,090,000"},
      {"letting_ref": "MG-KD-2041", "title": "2-bed flat, Barnawa GRA", "kind": "lock_bank", "label": "Lock bank", "due_at": null, "amount_display": "₦1,490,000"},
      {"letting_ref": null, "title": "Invite from Landlord Sani", "kind": "accept_invite", "label": "Accept invite", "due_at": "2026-12-05T09:00:00+01:00", "amount_display": null}
    ],
    "counts": {"lock_bank": 1, "pay_rest": 1, "extend_window": 0, "enter_code": 0, "mark_keys_ready": 0, "accept_invite": 1, "resolve_dispute": 0, "test_keys": 0},
    "total": 3
  },
  "meta": {"workspace": "sandbox"}
}
```

`label` is the same string as the row's `next_action` (24 characters or fewer). Cards with a null `letting_ref` open the invite list, not a letting.

## 2. `GET /api/v1/lettings`

| param | values |
|---|---|
| `status` | `needs_me`, `held`, `disputed`, `done`, `all` (default `all`) |
| `role` | `tenant`, `landlord`, `agent`, `resolver` (the caller's part) |
| `estate` | exact estate name, case-insensitive |
| `q` | up to 100 characters; matches ref, listing title, street address, neighbourhood, city, unit, tenant name, landlord name. Never codes. |
| `page`, `per_page` | integers, `per_page` max 100. Omit both for the whole list. |

Status groups overlap by design: `needs_me` = the caller has a next step; `held` = money is held (funded, dispatched, arrived, return states); `disputed`; `done` = not open (`is_open` false).

`counts` apply role, estate and search, but not the status chip, so the chips stay honest while one is selected. `estates` is the list for the estate filter, from the same set.

Each letting keeps every existing key and gains `estate` and `my_role` (`tenant|landlord|agent|resolver`).

```json
{
  "ok": true,
  "data": {
    "lettings": [
      {"ref": "MG-KD-8E9AC4", "state": "KD", "deal_state": "funded", "is_open": true, "estate": "Barnawa GRA", "my_role": "tenant",
       "unit_label": "Flat B", "rent_minor": 120000000, "total_hold_minor": 149000000, "total_hold_display": "₦1,490,000",
       "next_action": "Landlord marks it ready", "transfer": {"state": "paid"}, "window": null}
    ],
    "counts": {"needs_me": 0, "held": 1, "disputed": 0, "done": 0, "all": 1},
    "estates": [{"estate": "Barnawa GRA", "count": 1}],
    "page": {"page": 1, "per_page": null, "has_more": false, "total": 1}
  },
  "meta": {"workspace": "sandbox"}
}
```

(`lettings[]` is abridged here; the full row is the existing letting payload.) With paging on, `page` is `{"page": 2, "per_page": 20, "has_more": true, "total": 57}`.

Visibility: a member sees only lettings they are a party to; a resolver also sees disputed ones; a stranger gets `[]`. Counts are over that same set.

## 3. `GET /api/v1/lettings/{ref}` extras (single read only, not in the list)

Visible to the letting's parties and, when disputed, the resolver. A non-party gets 404 as before.

```json
{
  "timeline": [
    {"at": "2026-11-28T08:20:59+01:00", "actor_name": "Landlord Sani", "actor_role": "landlord", "event_key": "letting_drafted", "label": "Letting drafted"},
    {"at": "2026-11-28T08:21:10+01:00", "actor_name": "Landlord Sani", "actor_role": "landlord", "event_key": "landlord_locked", "label": "Landlord locked the deed and the payout bank"},
    {"at": "2026-11-28T08:22:31+01:00", "actor_name": "MaiGida", "actor_role": "system", "event_key": "transfer_received", "label": "₦400,000 received by bank transfer"},
    {"at": "2026-11-28T08:23:02+01:00", "actor_name": "Tenant Aisha", "actor_role": "tenant", "event_key": "funded", "label": "Rent paid into the hold"},
    {"at": "2026-11-28T08:30:00+01:00", "actor_name": "Landlord Sani", "actor_role": "landlord", "event_key": "dispatch", "label": "Landlord marked the flat ready"},
    {"at": "2026-11-28T08:40:00+01:00", "actor_name": "Agent Musa", "actor_role": "agent", "event_key": "arrive", "label": "Keys ready for the tenant"}
  ],
  "part_payments": [
    {"at": "2026-11-28T08:22:31+01:00", "amount_minor": 40000000, "amount_display": "₦400,000", "source_bank_last4": "1180", "matched": true}
  ],
  "evidence": [
    {"kind": "photo", "label": "Photo 1", "at": "2026-11-28T09:00:00+01:00"},
    {"kind": "video", "label": "Video 1", "at": "2026-11-28T09:00:00+01:00"}
  ],
  "window": {"kind": "pickup", "starts_at": "...", "ends_at": "...", "label_en": "...", "can_extend": true, "extended": false, "extended_once": false}
}
```

- Times are ISO 8601 in Lagos time, oldest first. `actor_role` is `tenant|landlord|agent|resolver|system`. The resolver is shown as "MaiGida Dispute Resolver", never by name.
- Event keys you can get: `letting_drafted`, `landlord_locked`, `transfer_received`, `window_extended`, `funded`, and the package's own (`dispatch`, `arrive`, `release`, `reject_no_return`, `reject_parcel`, `dispute`, `resolve`, `cancel`, `reject_draft`, `draft_expired`, `dispatch_expired`, `pickup_expired`, `payment_blocked`). An event the labels do not know is spelled out from its key.
- `part_payments[].matched` is true while the money counts toward the hold (waiting or applied) and false for excess, late or refund-due transfers. `source_bank_last4` is the tenant's own view only.
- `evidence` has no media key and no URL. All items from one dispute share one `at` (the manifest's save time; the manifest has no per-file time). Labels are numbered per kind.
- `window.extended_once` equals the existing `window.extended`. `window` is null when no window runs (for example once disputed).

## 4. Explore

`GET /api/v1/listings` params (all optional): `state`, `city`, `bedrooms`, `min_total_year_one_minor`, `max_total_year_one_minor` (must be at least the min), `verified_only`. "Budget" is the all-in figure (`total_year_one_minor`: rent plus every mandatory fee). Unknown params are 422.

Response gains `total` (flats matching), and each card gains:

```json
{
  "all_in_minor": 149000000, "all_in_display": "₦1,490,000",
  "listed_by": {"name": "Agent Musa", "role": "agent"},
  "landlord": {"name": "Landlord Sani", "linked": true}
}
```

`listed_by.role` is `landlord|agent|caretaker|external`. External feed flats: `listed_by` is `{"name": "<source name>", "role": "external"}` and `landlord` is `null`. `landlord.linked` is always true for owned listings today (`shortcut:` comment in `VerifiedLandlordSummary`).

`GET /api/v1/states?include=counts` adds `listings_count` to every state: flats with status `available` in that state (0 when none). Without `include` the response is unchanged. These counts ignore the other Explore filters.

## 5. `POST /api/v1/listings/check`

Signed in. Writes nothing (no `quote_checks` row, no listing). `throttle:60,1`.

Request:

```json
{"state": "KD", "rent_minor": 250000000, "agency_fee_minor": 50000000, "legal_fee_minor": 25000000, "caution_minor": 37500000}
```

`state` required (code or name, as on the listing form). `rent_minor` required. Send the agency fee as `agency_fee_minor` or `agency_fee_bps` (1000 = 10%), not both. `legal_fee_minor` and `caution_minor` optional. Whole naira only. Floats, unknown fields and unknown states are 422.

A fee sent as an amount is read as the smallest percent of the rent that covers it, so the cap test equals the commit-time one (fee × 10 000 against rent × cap).

Response is the quote-check audit (same shape as `POST /quotes/check`), with `id: null`:

```json
{
  "ok": true,
  "data": {
    "id": null, "verdict": "flagged", "message": null,
    "violations": [
      {"code": "agency_over_cap", "message": "Agency fee of 20% exceeds the Kaduna cap of 10%.", "label": "Over 10% platform rule", "legal_status": "platform_rule", "detail": "Kaduna is a platform rule, not state law. The fee check ran when you opened this listing."}
    ],
    "warnings": [], "rent_period": {"period": "assumed_annual", "...": "..."}, "state_source": "request",
    "blocked_fees_minor": 50000000,
    "rule": {"state": "KD", "name": "...", "legal_status": "platform_rule", "label": "..."},
    "lines": [
      {"key": "rent", "label": "Rent", "amount_minor": 250000000, "display": "₦2,500,000", "status": "ok", "legal_minor": 250000000},
      {"key": "agency", "label": "Agency 20%", "amount_minor": 50000000, "display": "₦500,000", "status": "over_cap", "legal_minor": 25000000}
    ],
    "legal_total_minor": 0, "legal_total_display": "...", "savings_minor": 0, "savings_display": "..."
  }
}
```

(Sample values are illustrative. Line `status`: `ok`, `over_cap`, `refused`, `unchecked`. The detail text still ends "The fee check ran when you opened this listing."; the web form may drop that sentence.)

## 6. `GET /api/v1/inbox`

Params: `page` (as before), `kind` (new). Response keeps `messages` and `has_more` and gains `unread_count`:

```json
{"ok": true, "data": {"messages": [{"id": 41, "kind": "transfer", "body": "...", "delivered_at": "...", "unread": true, "title": "Transfer received"}], "has_more": false, "unread_count": 4}}
```

See deviation 11 for what `kind` does to read marks. `GET /inbox/unread` is unchanged.

## What the web mock still needs that does not exist

Listed as **later** (out of scope here, as asked): listing photo upload; dispute thread with messages and attachments (only reasons and a media manifest exist).

Also missing, from the notes' table:

- **Agent "Send reminder"** (Today card) and "Extend 24 h" by the agent: only the tenant can extend, and for 48 hours; no reminder action.
- **Inbox:** mark a single notice read, a deep link to the letting (the notice carries no letting ref in the payload), and the mock's sender line ("from Opay ••1180") for transfer notices.
- **Landlord page:** pending locks list as its own endpoint (use `status=needs_me&role=landlord`), payout bank change with a 24 h pause, revoke of an agent or caretaker link, per-link fee cap.
- **Payout bank:** the full 46+ bank and fintech list with search (`GET /banks` exists; its size and a search param were not checked).
- **Tenant pay:** "check now" poll and "new account number" action (checkout re-issues the same account; no forced new number).
- **Receipt:** server stores the PDF; saving the bytes is a client job.
- **Resolver:** audit trail view (the timeline above is the nearest), and a neutral queue endpoint (use `GET /lettings?status=disputed&role=resolver`).
- **Settings:** persisted renewal reminder, language and sound.
- **Shell:** needs-me count is `GET /today` `total`; unread is `GET /inbox/unread`; the role list for the switcher is not an endpoint (derive from `my_role` over the list).
- **Estate** is the listing's neighbourhood only; there is no separate estate entity or estate search on Explore.
- **Today** has no "waiting on someone else" or "done this week" lists as such: use `GET /lettings?status=held` and `status=done`; there is no "done this week" date filter.
- **Evidence timestamps** are per dispute, not per file.
- **Dispute messages, resolver notes and the mock's "tenant added 2 photos" activity lines** do not exist as events.

Not checked: the endpoints were exercised through Pest feature tests only, not against the running dev server on :8210 (left untouched), and no browser or Flutter client was run against them. The Paystack `sender_bank_account_number` field name is from memory of their payload, not verified against live docs.
