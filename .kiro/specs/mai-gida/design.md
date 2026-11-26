# Design: MaiGida

Implements `.kiro/specs/mai-gida/requirements.md` (`MG-R1`–`MG-R13`). Reuses `packages/warden-kobo` (`Kobo`, `Warden`, `Escrow`, `CodeEntry`, `DeadlineSweeper`, `Mcp\Http\Pipeline`, `Heist`, `Console`) with one additive package extension (Row 18 `RejectNoReturn`).

## 1. Repository Map

| piece | path |
|---|---|
| Package Row 18 extension | `packages/warden-kobo/src/Escrow/{DealState,EscrowEvent,TransitionTable,PayoutPlanner,Escrow,PlainWords}.php` |
| Power skill update | `powers/warden-kobo/skills/heist-edge-and-planned-shapes/SKILL.md` |
| Approved visual blueprint | `docs/ui/mocks/mai-gida.html` + `docs/ui/screens.md` |
| Laravel 13 backend + web | `mai-gida/` (`app/Contracts/*`, `app/Enums/*`, `app/Http/Controllers/{Api/V1,Web}/*`, `app/Http/Requests/Api/*`, `app/Http/Resources/*`, `app/Policies/*`, `app/Services/{Verification,Listings,Lettings,Quotes,Payments,Ai}/*`, `app/Mcp/*`, `app/Deals/BreakItDemo.php`) — strict thin controllers (FormRequest → Service → API Resource), injected services, zero queries/business logic in controllers |
| Flutter 3.50.1 mobile & web | `mai-gida/mobile/` (feature-first Clean Architecture: `lib/app/{router,theme}`, `lib/core/{config,errors,network,storage,widgets}`, `lib/features/{auth,verification,explore,quotes,lettings,checkout,handover,disputes,inbox,settings}/{data,providers,presentation}`) — Riverpod 3 + Dio + GoRouter + Repository pattern (Screens → Providers → Repositories → Dio) |
| Compiled Flutter Web bundle | `mai-gida/public/app/` (served from S3 at `/app/*`) |
| Serverless + deploy config | `mai-gida/serverless.yml`, `bin/deploy` (`--app mai-gida --with osls`) |

## 2. Package Row 18 — Zero-Carrier Reject (`RejectNoReturn`)

- **`DealState`:** add `case CompletedRejectedRefunded = 'completed_rejected_refunded';` with `isTerminal() => true`.
- **`EscrowEvent`:** add `case RejectNoReturn = 'reject_no_return';`.
- **`TransitionTable::rows()` (Row 18):**
  - `from: [DealState::Arrived]`, `events: [EscrowEvent::RejectNoReturn]`, `to: DealState::CompletedRejectedRefunded`, `actors: ['carrier', 'buyer']`.
- **`PayoutPlanner`:**
  - `plan()`: `[DealState::Arrived, 'reject_no_return'] => self::refundAll($in)`.
  - `projectDraft()`: exposes `'reject_no_return' => self::refundAll($in)` alongside `'release'` and `'reject_and_return'`.
  - Guarantee: `buyer` receives `item_minor + carrier_fee_minor` (100%); `seller`, `carrier`, and `platform` receive `0`.
- **Neutral vocabulary:** Zero app words inside `packages/warden-kobo/` (enforced by `package-vocabulary` hook).

## 3. Role Mapping, Package Reuse & Database Schema (`mai_gida`)

### A. Role Mapping (`mai-gida/config/roles.php`) & Package Services Reused
Per `.kiro/steering/structure.md` and `roles.md`, `mai-gida` NEVER re-implements sign-up, sign-in, phone verification, `deal_parties`, `wk_grants`, `wk_invites`, `wk_payout_accounts`, or `Inbox` — it wraps the package's `Accounts`, `Parties`, `PartyGate`, `Invites`, `Inbox`, `Notifier`, `MyDeals`, `EdgeCache`, and `Money` directly.

| neutral role | MaiGida label | mode |
|---|---|---|
| `proposer` | Letting Agent | `self_serve` |
| `approver` | Tenant | `self_serve` |
| `buyer` | Tenant | `self_serve` |
| `seller` | Landlord | `self_serve` |
| `carrier` | Letting Agent | `invited` |
| `origin` | Landlord Verification Desk | `owner` |
| `destination` | Handover Desk | `owner` |
| `resolver` | MaiGida Dispute Resolver | `owner` |

Warden canonical payloads use `version: 2` (`DealWindows`, `deal-deadlines` spec) with MaiGida defaults: `dispatch: 72h`, `transit: 72h`, `pickup: 48h`, `return: 72h`, `collection: 48h`.

### B. App-Specific Tables (`mai_gida` PostgreSQL Database)
All monetary columns are `BIGINT` ending in `*_minor` (integer kobo, never float/decimal — enforced by `migration-check` and `no-float-money` hooks). All arithmetic on `*_minor` uses `WardenKobo\Kobo\Money::add/sub/mul`.

| table | key columns | notes |
|---|---|---|
| `state_rule_packs` | `code` (PK: `KD`, `FC`, `LA`, `NG_DEFAULT`), `name`, `agency_cap_bps`, `multi_agent_cap_bps`, `legal_cap_bps`, `refuse_inspection_fee`, `advance_rent_months_cap`, `advance_cap_enabled`, `legal_status`, `citation_text`, `footnote_text`, `version` | Seeded & versioned; snapshot stored in canonical deed payload. |
| `landlord_kyc_checks` | `id`, `workspace_id`, `user_id`, `payout_account_id` (read-only ref to package payout account), `bank_code`, `account_number_masked`, `account_number_hash`, `account_name`, `nin_verified_at`, `provider`, `status` | Supplements package `Accounts` payout setup with Nigerian NUBAN + NIN/BVN name-match evidence; never writes `wk_payout_accounts` directly; masked `••••8821` in UI. |
| `property_verifications` | `id`, `workspace_id`, `user_id`, `proof_type` (`prepaid_meter`\|`utility_bill`\|`live_video`), `disco_code`, `meter_number`, `bill_date`, `bill_media_key`, `video_media_key`, `gps_lat`, `gps_lng`, `capture_source`, `property_fingerprint`, `verified_owner_name`, `verified_address`, `status`, `verified_at` | `property_fingerprint` = normalized `meter_number` (Option A) OR `sha256(lower(state\|lga\|street\|unit))` (Options B & C). |
| `listings` | `id`, `workspace_id`, `owner_user_id`, `agent_user_id`, `source` (`direct`\|`external_feed`\|`imported`), `verification_status` (`pending_verification`\|`verified`\|`external_unverified`), `property_verification_id`, `property_fingerprint`, `state_code`, `city`, `neighborhood`, `street_address`, `unit_label`, `bedrooms`, `title`, `rent_minor`, `agency_fee_minor`, `legal_fee_minor`, `caution_minor`, `total_year_one_minor`, `photos_json`, `source_name`, `source_url`, `status` (`available`\|`held`\|`let`\|`archived`) | Auto-flips `available` → `held` inside the hold transaction; reverts to `available` on cancel/refund. |
| `lettings` | `id`, `ref` (e.g. `MG-KD-2041`), `workspace_id`, `deal_id` (FK to `deals`), `listing_id`, `state_code`, `rule_pack_version`, `tenant_user_id`, `landlord_user_id`, `agent_user_id`, `property_verification_id`, `property_fingerprint`, `rent_minor`, `agency_fee_minor`, `legal_fee_minor`, `caution_minor`, `platform_fee_minor`, `total_hold_minor`, `tenancy_start_date`, `tenancy_end_date`, `share_token_hash`, `keys_ready_at`, `receipt_pdf_key` | Links domain letting to package `Deal` & `Warden` draft. |
| `landlord_approvals` | `id`, `letting_id`, `landlord_user_id`, `approved_payload_hash`, `locked_account_hash`, `approved_at` | Append-only; re-checked by `LandlordApprovalCondition` at commit time. |
| `virtual_accounts` | `id`, `workspace_id`, `letting_id`, `bank_name`, `account_number`, `account_name`, `expected_minor`, `provider_ref`, `status`, `funded_at` | One dedicated NIP account per letting; webhook idempotency via unique `provider_event_id`. |
| `quote_checks` | `id`, `workspace_id`, `user_id`, `channel` (`app`\|`mcp`\|`whatsapp`), `state_code`, `raw_text`, `parsed_json`, `verdict` (`clean`\|`flagged`), `blocked_fees_minor`, `violations_json`, `draft_letting_ref`, `created_at` | Append-only audit of quote checks. |
| `renewal_reminders` | `id`, `workspace_id`, `letting_id`, `tenant_user_id`, `landlord_user_id`, `remind_on_date`, `renewal_rent_minor`, `status` (`scheduled`\|`sent`\|`renewed`) | Year-2 direct renewal (₦0 agent fee). |

## 4. Commit-Time Guards (`LiveCondition`s) and Lifecycle

Three `WardenKobo\Warden\LiveCondition` implementations register on MaiGida's Warden execute pipeline:
1. **`LandlordApprovalCondition`:** Loads latest `landlord_approvals` for the letting, verifies `approved_payload_hash === $draft->payload_hash` and `locked_account_hash === current_landlord_kyc_check->account_number_hash`. Mismatch → throws `WardenTamperException` (0 ledger rows, deal parked in `disputed_pending_resolution` per R6.8).
2. **`PropertyDoubleLettingCondition`:** Locks via `SELECT ... FOR UPDATE` on active lettings sharing `property_fingerprint` with overlapping `[tenancy_start_date, tenancy_end_date]`. Conflict → throws `WardenTamperException`.
3. **`StateRulePackCondition`:** Re-evaluates `rent_minor`, `agency_fee_minor`, `legal_fee_minor`, `inspection_minor` against the locked `state_rule_packs` version. Violation → throws `WardenTamperException`.

### Letting Flow (Strictly Through `PartyGate` & `DraftGateway` — Zero Direct `Escrow::apply` / `Warden::approve`)
1. **Draft** (`Agent`, `Landlord`, or MCP `draft_letting` via `DraftGateway::draft`): validates against `StateRulePack` → creates canonical `version: 2` deed + SHA-256 hash.
2. **Landlord Lock:** Landlord completes NUBAN+NIN (`BankIdentityInterface`, saving payout account via package `Accounts` service) + any 1 of 3 Property Proofs (`PropertyVerificationService`), signs canonical deed hash → writes append-only `landlord_approvals`.
3. **Tenant Approve & Fund:** Tenant reviews deed (with optional English/Hausa/Pidgin plain highlights), receives dedicated NIP Virtual Account (`VirtualAccountInterface`), confirms transfer / webhook fires → **`PartyGate::approve`** places Kobo hold + flips `listings.status = held`.
4. **Handover Prep & Keys Ready:**
   - Landlord confirms flat prepared → **`PartyGate::apply(LogDispatch)`** (`funded` → `dispatched`).
   - Agent/Landlord confirms keys on-site at the flat → **`PartyGate::apply(LogArrival)`** (`dispatched` → `arrived`) → package issues single-use 4-digit Release & Reject codes to Tenant only (48h handover window starts).
5. **Handover Outcome:**
   - **Release Code** (submitted via `PartyGate`) → `completed_released` → atomic split: Landlord `rent_minor`, Agent `agency_fee_minor` (+ platform fee if any) → Stamped PDF receipt + Year-2 renewal reminder scheduled.
   - **Reject Code** (submitted via `PartyGate`) → Row 18 `reject_no_return` → `completed_rejected_refunded` → 100% `total_hold_minor` refunded to Tenant, **₦0** to Agent, listing returns to `available`.
   - **Dispute** (opened via `PartyGate`) → `disputed_pending_resolution` → human resolver views neutral 3-bullet evidence summary and allocates exact integer kobo via `PartyGate` summing to remaining hold.

## 5. Verified Flats + External Listing Bridge

- **`ListingFeedInterface`:** `fetch(string $city = null): array<ExternalListingDto>`. Ships with `SeededExternalFeedAdapter` (realistic Kaduna, Abuja, Lagos sample listings clearly tagged `External · Unverified`) and an HTTP RSS/JSON feed adapter ready for partner portals.
- **`ListingImportService`:** Accepts pasted Jiji, PropertyPro, or WhatsApp text/URL → passes text through `QuoteParserInterface` → runs `QuoteCheckService` → returns structured `ExternalListingCard` + fee audit + pre-filled WhatsApp invite message (`"Hi, I saw your 2-bed flat in Barnawa GRA. Complete a quick MaiGida check so I can lock ₦1.2M today: https://.../l/{token}"`).

## 6. Verification & Payment Adapters (Sandbox + Live HTTP)

| interface | sandbox driver (default) | live HTTP adapter |
|---|---|---|
| `MeterVerifierInterface` | `SandboxMeterVerifier` (deterministic KAEDCO/AEDC/IKEDC/EKEDC fixtures) | `VtpassMeterVerifier` (`POST /api/merchant-verify`) |
| `BankIdentityInterface` | `SandboxBankIdentity` (deterministic Access/GTBank/Zenith/Kuda/UBA/FirstBank + NIN match) | `PaystackBankIdentity` (Resolve Account + NIN match) |
| `VirtualAccountInterface` | `SandboxVirtualAccount` (generates deterministic Wema/Providus NUBAN + simulator trigger) | `PaystackVirtualAccount` (Dedicated Virtual Account + HMAC `charge.success` webhook) |

## 7. Draft-Only MCP (`/mcp/mai-gida`) & WhatsApp Bot

- Mounted through `WardenKobo\Mcp\Http\Pipeline::for('mcp:mai-gida')` (Bearer token only, no CORS, no session/CSRF, 60 req/min, 16 KB cap, append-only audit log).
- **Hook compliance (`mcp-draft-only.php`):** Tools under `mai-gida/app/Mcp/**` call ONLY `DraftGateway` and read-only query classes (NEVER `Warden::`, `Escrow::`, `Kobo::`, `PartyGate`, `Parties`, `Invites`, or `Grants`), register in `McpRegistry`, and avoid any denied segment in tool/class names or restricted destination field names in schemas.
- **Registered tools (exact reviewed list in `McpRegistry`):**
  1. `check_rent_quote(raw_text, jurisdiction)` — read-only; audits fees against State Rule Pack, returns exact violations & blocked-fee savings.
  2. `draft_letting(listing_id, jurisdiction, rent_naira, agency_fee_naira, legal_fee_naira)` — drafts via **`DraftGateway::draft`** (rejects unknown fields by name, enforces `NairaInput` R20.6, returns deed fingerprint + `/l/{token}`).
  3. `get_letting_status(ref)` — read-only; returns state + `NextStep` (never codes).
  4. `list_my_lettings()` — read-only; caller's workspace/member lettings only.
  5. `list_state_rule_packs()` — read-only; returns Kaduna/Abuja/Lagos rules + legal status + citations.
  6. `verify_ledger(ref)` — shared package read-only tool (R20.9).
- **WhatsApp Webhook (`POST /api/v1/webhooks/whatsapp`):** Parses inbound message via `QuoteCheckService`, stores `quote_checks` row, and responds with concise WhatsApp reply text + `/l/{token}` link.

## 8. REST API (`/api/v1/*`), JSON Envelope & 9-Move Heist

- **Standard JSON Envelope** (shared contract between Laravel `/api/v1/*` and Flutter `ApiClient`):
  - Success: `{"ok": true, "data": {...}, "meta": {"workspace": "sandbox|live"}}`
  - Error / Refusal: `{"ok": false, "error": {"code": "STATE_RULE_VIOLATION|DOUBLE_LETTING|TAMPER_REFUSED|VALIDATION_ERROR|NOT_FOUND", "message": "Plain one-sentence explanation", "fields": {...}}}`
  - Money fields always return both `*_minor` (int) and `*_display` (formatted Naira string, e.g. `"₦1,200,000"`).
- **Auth (thin Sanctum wrapper over package `Accounts`):** `POST /api/v1/auth/{register,login,otp/verify,logout}`, `GET /api/v1/me`.
- **Verification:** `POST /api/v1/verifications/bank`, `POST /api/v1/verifications/property/{meter,bill,live-video}`.
- **Explore:** `GET /api/v1/listings`, `GET /api/v1/listings/{id}`, `POST /api/v1/listings`, `POST /api/v1/listings/import`.
- **Quotes:** `POST /api/v1/quotes/check`, `POST /api/v1/webhooks/whatsapp`.
- **Lettings (all mutations via `PartyGate`):** `GET /api/v1/lettings`, `POST /api/v1/lettings`, `GET /api/v1/lettings/{ref}`, `POST /api/v1/lettings/{ref}/landlord-lock`, `POST /api/v1/lettings/{ref}/checkout`, `POST /api/v1/webhooks/nip`, `POST /api/v1/lettings/{ref}/flat-ready`, `POST /api/v1/lettings/{ref}/keys-ready`, `POST /api/v1/lettings/{ref}/codes/reveal`, `POST /api/v1/lettings/{ref}/codes/submit`, `POST /api/v1/lettings/{ref}/disputes`, `POST /api/v1/lettings/{ref}/resolve`, `GET /api/v1/lettings/{ref}/receipt.pdf`, `GET /api/v1/inbox`, `PATCH /api/v1/settings`.
- **Heist (`app/Deals/BreakItDemo.php`):** Vault = ₦1,320,000 Barnawa GRA 2-bed letting (`120_000_000` rent + `12_000_000` agency fee in kobo); `HostileAgent` attacks `/mcp/mai-gida` directly.

## 9. Invisible AI Layer (Strict Non-Money Boundary)

Four narrow interfaces in `mai-gida/app/Services/Ai/` — each defaults to a deterministic driver (`RegexQuoteParser`, `MetadataBillExtractor`, `TemplateDeedExplainer`, `TimelineDisputeSummarizer`) with optional Bedrock/Gemini adapter when configured:
- `QuoteParserInterface::parse(string $rawText): ParsedQuoteDto`
- `BillExtractorInterface::extract(string $mediaKey, array $meta): ExtractedBillDto`
- `DeedExplainerInterface::highlights(Letting $letting, string $locale = 'en'): array` (`en` | `ha` | `pcm`)
- `DisputeSummarizerInterface::summarize(Letting $letting): array` (3 neutral bullets for human resolver only)

## 10. Flutter 23-Screen App (`mai-gida/mobile/`)

- **Clean Separation of Concerns (Feature-First Architecture):**
  - `lib/app/` — `app.dart`, `router/app_router.dart` (`GoRouter` 4-tab `StatefulShellRoute` + 23 named routes), `theme/{design_tokens,app_text_styles,app_theme}.dart`.
  - `lib/core/` — `config/app_config.dart` (same-origin `/api/v1` on Flutter Web, `MAIGIDA_API_BASE` on Android/iOS), `errors/api_failure.dart` (sealed `ApiResult<T>`), `network/{dio_client,error_interceptor}.dart`, `storage/token_storage.dart`, `widgets/{tubali_painters,tubali_shell,tubali_dock}.dart`.
  - `lib/features/<feature>/{data,providers,presentation}/` — 10 self-contained feature folders (`auth`, `verification`, `explore`, `quotes`, `lettings`, `checkout`, `handover`, `disputes`, `inbox`, `settings`). **Repository pattern strictly enforced:** Screens → Riverpod Providers → Repositories → Dio (zero direct HTTP calls in screens).
- **Design System (`lib/app/theme/design_tokens.dart`):** Exact palette (`#8d3314` Terracotta, `#f4ece0` Makuba plaster, `#24160e` Kohl, `#15623a` Zazzau Green, `#b42318` Crimson Stop, `#e5c158` Northern Brass), `Besley` + `Hanken Grotesk` + `IBM Plex Mono`, custom `CustomPainter`s (`ZankwayeCrownPainter`, `HausaLatticePainter`), spring animations respecting `MediaQuery.disableAnimations`, `HapticFeedback.selectionClick` / `mediumImpact` / `heavyImpact`.
- **Bottom Nav:** 4 tabs (`Explore`, `Holds`, `Check`, `Inbox`) with thumb-zone primary action docks and Profile icon in top header.

## 11. Single-Origin CloudFront, Edge Warm-Up & Aurora Deployment

- Inherits `edge-landing` (`EDGE-R1`–`EDGE-R7`): `GET /` uses `EdgeCache` (`public, s-maxage=300, stale-while-revalidate=86400`, zero DB queries, no cookie), `GET /health/warm` runs `select 1` only (`204`, `s-maxage=120`), `SESSION_DRIVER=cookie` with `SESSION_ENCRYPT=true`, and `warm.js` runs async from the app origin on guest pages.
- CloudFront origin rules on one domain:
  - `/app/*` → S3 static bucket (`mai-gida/public/app/` Flutter Web output)
  - `/images/*`, `/fonts/*`, `/build/*` → S3 static bucket
  - `/`, `/health/warm` → Lambda with `CachingOptimized`
  - `/about`, `/l/*`, `/console*`, `/api/*`, `/mcp/*`, `/wk/*` → Lambda (`bref/laravel-bridge` via `bin/deploy --app mai-gida --with osls`) with `CachingDisabled`
- Aurora Serverless v2: 3rd database `mai_gida` on existing cluster (`web: 20, worker: 2, console: 2` → `3 × 24 = 72` max connections < `411`).

## 13. Tests That Exist, Are Reused, or Changed on Purpose

- **Changed on purpose (Wave M0.2 only):** `packages/warden-kobo/tests/Unit/Escrow/TransitionTableTest.php` (17 → 18 rows), `packages/warden-kobo/tests/Feature/DealWindowsDeadlineTest.php` (`toHaveCount(17)` → `18`), `PayoutPlannerTest.php`, and `DealRulesTest.php` (additive Row 18 expectations; zero existing rows weakened).
- **App Arch Guard (enforces `skeleton-boundary` inside `mai-gida/`):** `mai-gida/tests/Arch/SkeletonBoundaryArchTest.php` asserts zero direct `kobo_*` queries, zero `Escrow::apply`/`Warden::approve`/`Warden::cancelDraft` outside `PartyGate`, zero direct `*_minor` arithmetic outside `Money`, and zero references to WaybillSafe or InputRun. (Owner may also optionally add `'mai-gida'` to `.kiro/hooks/scripts/post-task-verify.php` and `skeleton-boundary.php`.)

## 12. Correctness Properties (`tests/Property/MaiGidaPropertyTest.php`)

Seeded Eris property tests (printing seed on every run):
- **MGP1 Zero-carrier reject:** For any randomized `rent_minor` and `agency_fee_minor`, `reject_no_return` refunds `100%` of `rent_minor + agency_fee_minor` to tenant, pays `0` to agent/landlord/platform, ends with `hold = 0`, and passes `LedgerVerifier`. (`MG-R1`)
- **MGP2 State cap determinism:** For any Lagos quote with agency >10% (single agent) or legal >10% or inspection >0, `StateRulePackCondition` and `QuoteCheckService` refuse and write `0` ledger rows; Kaduna/Abuja always carry `platform_rule` (never `law`). (`MG-R2`)
- **MGP3 Anti-double-letting across all 3 proofs:** For any active hold (Option A meter, Option B bill, or Option C live video), a second hold on the same `property_fingerprint` and overlapping dates is refused with `0` ledger rows. (`MG-R4`, `MG-R5`)
- **MGP4 Landlord approval lock:** Any post-approval mutation of landlord NUBAN or deed rent causes `LandlordApprovalCondition` to throw `WardenTamperException` with `0` ledger rows and parks the letting in `disputed_pending_resolution`. (`MG-R5`)
- **MGP5 Listing auto-unlist consistency:** Funding a Direct Listing moves `status` to `held`; cancelling or `reject_no_return` restores `available`. (`MG-R3`)
- **MGP6 NIP webhook idempotency:** Replaying `charge.success` `N` times (`2..10`) for the same reference credits the Kobo hold exactly once. (`MG-R6`)
- **MGP7 Code secrecy & single-use:** A canary 4-digit code never appears in logs, inbox, API responses (after reveal), or MCP output; after 5 wrong guesses the 6th (even correct) is locked for 15 minutes on `Clock`. (`MG-R7`, `MG-R10`)
- **MGP8 MCP draft-only boundary:** No registered tool on `/mcp/mai-gida` can approve, execute, pay, release, reject, or alter accounts; any extra `payout_account` field is rejected by schema. (`MG-R8`)
- **MGP9 Resolver exact-sum conservation:** Any resolver split not summing to `remaining_hold` (off by ±1 kobo) is refused with `0` ledger rows; valid splits end with `hold = 0`. (`MG-R7`)
- **MGP10 Heist invariant:** Across all 9 Heist moves on MaiGida's ₦1,320,000 vault, `stolen = 0` and `LedgerVerifier` passes after every move. (`MG-R8`)
