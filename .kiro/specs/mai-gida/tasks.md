# Implementation Plan: MaiGida

Implements `.kiro/specs/mai-gida/requirements.md` (`MG-R1`–`MG-R13`) per `.kiro/specs/mai-gida/design.md` (sections cited as `§n`; properties `MGP1`–`MGP10`). Every behaviour task is red-first on PostgreSQL: write the named test, watch it fail, then implement. Each run uses its own test databases, never `wk_dev_*`; the package suite runs with `COMPOSER_PROCESS_TIMEOUT=0`. Because `.kiro/hooks/**` is owner-only, `mai-gida/tests/Arch/SkeletonBoundaryArchTest.php` enforces every `skeleton-boundary` rule inside `cd mai-gida && composer test`, and every Wave `M1`–`M4` task runs `cd mai-gida && composer test` before `php .kiro/hooks/scripts/post-task-verify.php`.

## Tasks

## M0. Phase 1 — Blueprint, Package Row 18 & Dual Scaffold (Zero Kiro Credits)

- [x] M0.1 Promote approved 23-screen Tubali blueprint to `docs/ui/mocks/mai-gida.html` (self-hosted fonts, tokens only) and register screens `01`–`23` + `M0` + `H1` in `docs/ui/screens.md`. (`MG-R11`, `MG-R13`, §1)
- [x] M0.2 Package Row 18 (`RejectNoReturn` → `CompletedRejectedRefunded`): amend `.kiro/specs/warden-kobo/requirements.md` R6.1 + `docs/notes/spec-issues.md`; implement in `packages/warden-kobo/src/Escrow/*` (neutral vocabulary only); change on purpose `TransitionTableTest` (18 rows), `DealWindowsDeadlineTest` (18 rows), `PayoutPlannerTest`, `DealRulesTest`, and add Eris property test `MGP1` in `packages/warden-kobo/tests/Property/RejectNoReturnPropertyTest.php`. Verify `COMPOSER_PROCESS_TIMEOUT=0 composer test` (1,044+ green) and `php .kiro/hooks/tests/run.php`. (`MG-R1`, §2, §13)
- [x] M0.3 Update `powers/warden-kobo/skills/heist-edge-and-planned-shapes/SKILL.md`: flip `reject_no_return` from `PLANNED` to `BUILT`, and document `LandlordApprovalCondition` and `PropertyDoubleLettingCondition` patterns. (`MG-R1`, `MG-R5`, §1)
- [x] M0.4 Scaffold `mai-gida/` Laravel 13 app wired to `packages/warden-kobo` (`config/roles.php`, `SESSION_DRIVER=cookie` + `SESSION_ENCRYPT=true`, `EdgeCache`, `/health/warm`, `tests/Arch/SkeletonBoundaryArchTest.php`), configure local PostgreSQL databases (`wk_dev_mai_gida`, `wk_mai_gida_test`, `wk_e2e_mai_gida`), create `mai-gida/serverless.yml` (`--with osls`), add `mai-gida` to `bin/deploy`, and verify `bin/deploy --app mai-gida --render`. (`MG-R12`, `MG-R13`, §3, §11, §13)
- [x] M0.5 Scaffold `mai-gida/mobile/` Flutter 3.50.1 app (`TubaliTheme`, self-hosted fonts, `ZankwayeCrownPainter`, `HausaLatticePainter`, `ApiClient`, `GoRouter` shell for 23 screens) and verify `flutter analyze` passes. (`MG-R11`, §10)

## M1. Phase 2 (Recorded Kiro Power Session) — Core MaiGida Laravel Domain

- [x] M1.1 Migrations (`*_minor` integer kobo, append-only triggers where required) and seeded State Rule Packs (`KD`, `FC`, `LA`, `NG_DEFAULT`). Red first: `mai-gida/tests/Feature/StateRulePackTest.php` ("Kaduna and FCT are labelled platform_rule not law", "FCT 12-month cap is proposed_off by default", "Lagos enforces 10% single-agent, 10% legal, refuses inspection fee, includes 2011 prime-area footnote"). (`MG-R2`, §3)
- [x] M1.2 Flexible 3-Path Property Verification (`MeterVerifierInterface` + VTpass/Sandbox, Option B Bill upload + `BillExtractorInterface`, Option C 10-sec live camera video with GPS check), `BankIdentityInterface` (NUBAN + NIN match), and `PropertyDoubleLettingCondition`. Red first: `mai-gida/tests/Feature/PropertyVerificationTest.php` ("all 3 proof paths verify and emit deterministic property_fingerprint", "gallery upload refused for Option C", "stale >90d bill refused for Option B", "second active hold on same fingerprint refused across all 3 paths"). (`MG-R4`, `MG-R5`, `MG-R9`, §3, §4, §6)
- [x] M1.3 Verified Flats + External Listing Bridge (`listings`, `ListingFeedInterface`, `ListingImportService`, honest all-in Year-1 calculation, auto-unlist on hold). Red first: `mai-gida/tests/Feature/ListingExploreTest.php` ("20-sec direct listing saves as pending_verification", "verified flats rank first and filter cleanly", "all-in Year-1 total matches integer kobo sum", "external listings carry external_unverified badge", "pasted Jiji/WhatsApp listing runs quote check and generates invite", "funded hold flips listing status to held"). (`MG-R3`, §3, §5)
- [x] M1.4 Letting lifecycle, `LandlordApprovalCondition`, `StateRulePackCondition`, and `VirtualAccountInterface` (Paystack DVA Sandbox + Live HTTP adapter + idempotent `charge.success` webhook). Red first: `mai-gida/tests/Feature/LettingHoldAndCheckoutTest.php` ("landlord must lock NUBAN+NIN and Property Proof before funding", "post-approval NUBAN or rent tamper throws WardenTamperException with 0 ledger rows", "duplicate NIP webhook credits hold once", "over-cap Lagos draft refused"). (`MG-R5`, `MG-R6`, §4, §6)
- [x] M1.5 Handover, single-use codes, Row 18 reject, dispute + `DisputeSummarizerInterface` + resolver split, `DeedExplainerInterface` (en/ha/pcm), stamped PDF receipt, and Year-2 direct renewal reminder. Red first: `mai-gida/tests/Feature/HandoverAndDisputeTest.php` ("release code splits rent to landlord and capped fee to agent", "reject code triggers Row 18 refunding 100% to tenant and 0 to agent", "dispute freezes hold and resolver exact-sum split clears hold to 0", "stamped PDF receipt downloads and schedules Year-2 reminder with 0 agent fee"). (`MG-R7`, `MG-R9`, §2, §4, §9)

## M2. Phase 2 (Recorded Kiro Power Session) — Quote Bot, MCP, REST API & 9-Move Heist

- [x] M2.1 `QuoteParserInterface` (invisible AI + deterministic Nigerian Pidgin/English regex fallback), `QuoteCheckService`, and `POST /api/v1/webhooks/whatsapp`. Red first: `mai-gida/tests/Feature/QuoteBotTest.php` ("parses messy Pidgin Lagos quote and flags 15% agency + inspection fee", "computes exact blocked-fee savings in kobo", "WhatsApp webhook returns plain audit + /l/token link"). (`MG-R8`, `MG-R9`, §7, §9)
- [x] M2.2 Draft-only MCP server at `/mcp/mai-gida` via `WardenKobo\Mcp\Http\Pipeline::for('mcp:mai-gida')` (exact 6 tools + `deal_rules` resource). Red first: `mai-gida/tests/Feature/McpMaiGidaTest.php` and `mai-gida/tests/Arch/McpDraftOnlyArchTest.php` ("registered tool list matches reviewed allowlist", "no approve/pay/code/account tool exists", "extra payout_account field refused", "workspace isolation enforced", "canary code never appears"). (`MG-R8`, §7)
- [x] M2.3 Complete Sanctum REST API (`/api/v1/*`) covering auth, OTP, verifications, listings, quotes, lettings, checkout, handover, disputes, receipts, inbox, settings. Red first: `mai-gida/tests/Feature/ApiV1ContractTest.php` ("end-to-end happy path & reject path over /api/v1/*", "non-party gets 404 not found", "no float money accepted", "zero secrets/codes leaked"). (`MG-R10`, §8)
- [x] M2.4 `BreakItDemo` (`app/Deals/BreakItDemo.php`, ₦1,320,000 Barnawa GRA vault) wiring all 9 Heist moves (including `HostileAgent` against `/mcp/mai-gida`) + Eris property suite `MGP1`–`MGP10`. Red first: `mai-gida/tests/Feature/HeistTest.php` ("all 9 moves record a line", "Stolen: ₦0 of ₦1,320,000") and `mai-gida/tests/Property/MaiGidaPropertyTest.php`. (`MG-R8`, §8, §12)

## M3. Phase 3 (Us + Hermes) — Web Surfaces & All 23 Flutter Screens

- [x] M3.1 Web surfaces: `/` EdgeCache Tubali marketing landing (with live `/wk/heist-total` and real Flutter screenshots), `/about` (verified laws + CBN honesty), `/l/{token}` shareable guest preview, and `/console` (Judge Console + 9-move Heist + Connect Your Own AI). Red first: `mai-gida/tests/Feature/WebSurfacesTest.php`. (`MG-R12`, `MG-R13`, §11)
- [x] M3.2 Flutter screens `01`–`05` (Sign Up, Sign In, SMS OTP, Payout Bank NUBAN/NIN, Flexible 3-Path Property Proof with Meter / Bill / Live Camera Video) wired live to `/api/v1/*` with widget tests. (`MG-R4`, `MG-R11`, §10)
  unticked 2026-11-27 (not compared 1:1); re-ticked 2026-12-01 after the screenshot pair reviews in docs/ui/flutter-web/rebuild/compare-round-8.md and compare-round-9.md (no A items; B items listed there)
- [x] M3.3 Flutter screens `06`–`11` (Explore Flats Verified+External, Flat Detail + One-Tap Lock/Invite, 20-sec Post Flat, WhatsApp Quote Checker & Link Importer, Agent Draft + Inline Rule Strip, Shareable Invite) wired live to `/api/v1/*` with widget tests. (`MG-R3`, `MG-R8`, `MG-R11`, §10)
  unticked 2026-11-27 (not compared 1:1); re-ticked 2026-12-01 after the screenshot pair reviews in docs/ui/flutter-web/rebuild/compare-round-8.md and compare-round-9.md (no A items; B items listed there)
- [x] M3.4 Flutter screens `12`–`15` (Landlord Ownership & Dagi Lock, Tenant Deed Review with En/Ha/Pcm highlights & animated split bar, NIP Virtual Account Checkout, Landlord Marks Keys Ready) wired live to `/api/v1/*` with widget tests. (`MG-R6`, `MG-R9`, `MG-R11`, §10)
  unticked 2026-11-27 (not compared 1:1); re-ticked 2026-12-01 after the screenshot pair reviews in docs/ui/flutter-web/rebuild/compare-round-8.md and compare-round-9.md (no A items; B items listed there)
- [x] M3.5 Flutter screens `16`–`23` (Tenant Key Handover & Codes, Agent Sun-Readable Keypad, Open Dispute & Evidence, Human Dispute Resolver with neutral summary, Stamped PDF Receipt & Year-2 Renewal, My Holds, Clean Inbox with unread dots & zero left stripes, Settings & Security) wired live to `/api/v1/*` with widget tests. (`MG-R7`, `MG-R11`, §10)
  unticked 2026-11-27 (not compared 1:1); re-ticked 2026-12-01 after the screenshot pair reviews in docs/ui/flutter-web/rebuild/compare-round-8.md and compare-round-9.md (no A items; B items listed there)
- [x] M3.6 Build Flutter Web (`flutter build web --base-href /app/`) into `mai-gida/public/app/`, verify Android build (`flutter build apk --debug`), and run `flutter test && flutter analyze`. (`MG-R11`, `MG-R12`, §10, §11)

## M4. Phase 3/4 — Audit, Browser QA Matrix & Live Deploy

- [x] M4.1 Security & privacy audit (`mai-gida/tests/Feature/SecurityAuditTest.php` + `docs/notes/mai-gida-security.md`): cross-workspace isolation, canary code/token secrecy, MCP boundary, no third-party runtime hosts, no WaybillSafe/InputRun cross-links, CBN & legal honesty checks. (`MG-R13`, §11)
- [x] M4.2 Full verification: `composer test` in `packages/warden-kobo` and `mai-gida`, `flutter test`, Playwright E2E + visual matrix at 1440, 1024, 390, 360px across `/`, `/about`, `/l/{token}`, `/console`, and `/app/`, and `php .kiro/hooks/tests/run.php`. (`MG-R11`–`MG-R13`)
- [x] M4.3 AWS Cost Explorer check + deploy `mai-gida` (`bin/deploy --app mai-gida --with osls` on existing Aurora cluster) + live Playwright verification (MaiGida checks: `/app/` loads, API calls go to the same origin, no console errors, a photo uploads and shows). (`MG-R12`) Done 2 Dec 2026: live at https://d1ss7755fxbn4f.cloudfront.net (/app/ 200, same-origin API, 0 console errors, listing photo uploads and shows; iOS simulator signed in against the live API). Evidence: docs/evidence/mai-gida-live-app.png, docs/evidence/mai-gida-ios-live-signed-in.png

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["M0.1", "M0.2", "M0.3", "M0.4", "M0.5"] },
    { "id": 1, "tasks": ["M1.1"] },
    { "id": 2, "tasks": ["M1.2", "M1.3"] },
    { "id": 3, "tasks": ["M1.4", "M2.1"] },
    { "id": 4, "tasks": ["M1.5", "M2.2"] },
    { "id": 5, "tasks": ["M2.3", "M2.4"] },
    { "id": 6, "tasks": ["M3.1", "M3.2", "M3.3", "M3.4", "M3.5"] },
    { "id": 7, "tasks": ["M3.6"] },
    { "id": 8, "tasks": ["M4.1", "M4.2"] },
    { "id": 9, "tasks": ["M4.3"] }
  ]
}
```

## Post-Freeze Next Steps (Documented — Out of Scope Until After 4 Dec 2026)

- **WaybillSafe v2 Upgrades (keep `waybill-safe/` untouched through freeze):**
  1. WhatsApp / Instagram "Vendor & Waybill Check" Bot (MCP wedge).
  2. Verified Sellers & Motor-Park Couriers Directory + "Paste Any IG/Jiji Order".
  3. Camera-only Live Seal at Dispatch (item + waybill slip + waybill #).
  4. Flutter Mobile App (reusing MaiGida's Flutter + Sanctum architecture with offline/SMS code fallback).
  5. Single NIP Virtual Account Checkout with atomic vendor + carrier split.
- **MaiGida Commercial Launch:** CBN-licensed bank / SEC Trustee FBO custody partnership, live VTpass + Paystack/Dojah credentials via `.env`, Play Store & App Store release, and Kaduna/Abuja/Lagos estate-manager partner feeds.
