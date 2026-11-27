# Requirements: MaiGida (Third Showcase App — Web & Flutter Mobile)

Extends `.kiro/specs/warden-kobo/` (R1–R29) and `.kiro/specs/heist/` (`HEIST-R1`–`HEIST-R8`). Source: `maigida_master_plan.md` (v2). IDs `MG-R<n>.<m>` are stable; never renumber. Money is integer kobo (`*_minor`); time comes from the `Clock`; package code keeps neutral roles only.

## Glossary

- **Tenant** (`buyer` in package): payer who checks quotes, locks rent into escrow, inspects keys, and holds the Release and Reject Codes.
- **Landlord** (`seller` in package): property owner whose verified payout account (NUBAN + NIN/BVN) is locked before funding and receives rent directly on key release.
- **Agent** (`carrier` in package): letting intermediary who lists flats, drafts lettings, facilitates key handover, and receives capped commission only on key release (₦0 on reject).
- **Listing**: a rental flat in `Explore`, either direct (`pending_verification` or `verified`) or imported/aggregated (`external_unverified`).
- **Property Proof**: one of three interchangeable verification proofs — Option A (Prepaid Meter #), Option B (Postpaid Utility / Estate Bill), or Option C (10-second camera-only GPS-pinned live walkthrough video).
- **State Rule Pack**: jurisdiction configuration encoding agency/legal/extra fee rules with an explicit legal label (`LAW`, `PLATFORM RULE · NOT LAW`, or `PROPOSED · OFF`).
- **Deed**: the canonical Warden draft payload (rent, capped fees, landlord payout account, property proof, plain-language terms) and its SHA-256 hash.

## MG-R1. Package Row 18 — Zero-Carrier Reject

**User story:** As a tenant who walks away at key inspection because the flat is wrong or occupied, I want 100% of my rent and agency fee refunded with ₦0 paid to the agent, so no one profits from a failed handover.

1.1 THE package (`packages/warden-kobo`) SHALL add Row 18 to `TransitionTable`: from `arrived`, event `reject_no_return` (`EscrowEvent::RejectNoReturn`) SHALL transition to terminal state `completed_rejected_refunded` (`DealState::CompletedRejectedRefunded`), authorized for `carrier` and `buyer`.
1.2 `PayoutPlanner` SHALL map `[DealState::Arrived, 'reject_no_return']` to `refundAll($in)`, refunding 100% of `item_minor + carrier_fee_minor` to `buyer` and paying `0` kobo to `carrier`, `seller`, and `platform`.
1.3 `DealState::CompletedRejectedRefunded::isTerminal()` SHALL return `true`, and every deal reaching it SHALL end with hold balance `0` (R6.6).
1.4 ALL package additions SHALL use neutral vocabulary only (`buyer`, `seller`, `carrier`, `deal`); NO MaiGida domain words (`tenant`, `landlord`, `agent`, `rent`, `maigida`) SHALL appear inside `packages/warden-kobo/` (R3.1).
1.5 EXISTING 17 transitions and payout calculations for WaybillSafe and InputRun SHALL remain unchanged.

## MG-R2. State Rule Packs and Legal Honesty

**User story:** As a Nigerian tenant or agent, I want fee checks to tell me truthfully whether a cap is statutory law or a MaiGida platform rule, so I can trust the guidance in Kaduna, Abuja, and Lagos.

2.1 EVERY State Rule Pack SHALL carry an explicit `legal_status` (`law`, `platform_rule`, or `proposed_off`) and a verifiable citation string rendered on `/about` and in-app rule strips.
2.2 **Kaduna** SHALL enforce a 10% agency fee cap labelled `PLATFORM RULE · NOT LAW`, citing *Kaduna State Landlord and Tenant Law No. 17, 2018* (which carries no statutory agency cap).
2.3 **FCT Abuja** SHALL enforce a 10% agency fee cap labelled `PLATFORM RULE · NOT LAW`, and SHALL include an optional 12-month advance-rent cap labelled `PROPOSED · OFF` (off by default), citing *FCT Rental Payments (Regulation) Bill (HB. 2839)*.
2.4 **Lagos** SHALL enforce statutory caps labelled `LAW`: maximum 10% single-agent fee (15% combined multi-agent), maximum 10% legal/agreement fee, refusal of caution deposits (owner ruling 27 Nov 2026), and refusal of unofficial inspection fees, citing *Section 32(2)(a), LASRERA Law* and Lagos Ministry of Housing guidance. `/about` and Lagos rule details SHALL include the footnote noting statutory exemptions for Apapa, Ikeja GRA, Ikoyi, and Victoria Island under the *Lagos State Tenancy Law 2011*.
2.5 **Other States** SHALL support an operator-configured cap (default 10%) labelled `PLATFORM RULE · NOT LAW`.
2.6 WHEN a draft violates an active rule in its State Rule Pack, THE app SHALL refuse the draft with a plain-words reason naming the exact offending fee and legal label, and SHALL write zero ledger rows.

## MG-R3. Verified Flats and External Listing Bridge (`Explore`)

**User story:** As a tenant opening MaiGida for the first time, I want to browse flats with honest all-in Year-1 totals or paste any external listing link, so the app is immediately useful and every flat can be locked safely.

3.1 THE app SHALL provide a two-tier `Explore` feed filtering by city/state, bedrooms, max all-in Year-1 budget, and a `Verified only` toggle.
3.2 **Direct Listings (Tier 1):** A signed-in landlord or agent SHALL be able to publish a flat in one quick step (photos, address/unit, state pack, annual rent, capped fees) with status `pending_verification` (zero upfront KYC wall), or attach a Property Proof upfront to receive the `verified` badge and top-of-feed priority.
3.3 EVERY Direct Listing card SHALL display the honest all-in Year-1 total (`rent + agency + legal + caution`) computed from integer kobo (`*_minor`), never hiding mandatory fees.
3.4 WHEN an escrow hold is funded on a Direct Listing, THE app SHALL atomically transition `listings.status` from `available` to `held`, removing it from active `Explore` results until cancelled/refunded.
3.5 **External Listings and Importer (Tier 2):** THE app SHALL define `ListingFeedInterface` for ingesting external/partner feeds, honestly badged `External · Unverified` with source attribution and external URL, AND SHALL provide `POST /api/v1/listings/import` accepting any pasted Jiji, PropertyPro, or WhatsApp listing text/URL.
3.6 TAPPING any external listing SHALL automatically run `QuoteCheckService` on its advertised fees and provide a one-tap **"Invite to MaiGida Hold"** shareable WhatsApp message and onboarding link.

## MG-R4. Flexible Deferred 3-Path Property Verification

**User story:** As a landlord whose flat shares a compound meter or sits in a new estate, I want to verify my flat using whichever proof I actually have, so I am not blocked by a prepaid-meter-only gate.

4.1 BEFORE any escrow hold may be locked by a landlord, THE landlord SHALL pass **NUBAN + NIN/BVN name match** via `BankIdentityInterface` (deterministic Sandbox driver + Live HTTP adapter).
4.2 PROPERTY PROOF SHALL be deferred until a hold is initiated (or completed upfront for a `Verified Flat` badge) and SHALL accept any ONE of three interchangeable paths:
  a. **Option A — Prepaid Electricity Meter:** verified via `MeterVerifierInterface` (VTpass/DisCo contract supporting `kaduna-electric`, `abuja-electric`, `ikeja-electric`, `eko-electric`) returning `customer_name`, `address`, and normalized `meter_number`.
  b. **Option B — Postpaid Utility / Estate Service-Charge Bill:** uploaded bill photo/PDF dated within 90 days on the workspace clock, matching the landlord's identity/address.
  c. **Option C — 10-Second Live Walkthrough Video:** camera-only capture (gallery upload disabled in client, server requires `capture_source = live_camera` + GPS coordinates within the stated city/LGA bounding box).
4.3 ALL three proof paths SHALL produce a canonical `property_fingerprint`: normalized `meter_number` when Option A is used, OR SHA-256 of normalized `(state_code | lga | street_address | unit_label)` for Options B and C.

## MG-R5. Commit-Time Guards (`LiveCondition`s)

**User story:** As a tenant and as a landlord, I want Warden to re-verify landlord consent, double-letting protection, and state fee rules right before money moves, so no race or post-approval edit can steal rent.

5.1 `LandlordApprovalCondition` (`LiveCondition`) SHALL re-verify at Warden commit time that the landlord's signed approval hash still matches the canonical deed hash and that the landlord's locked payout NUBAN has not changed; on mismatch it SHALL refuse with `WardenTamperException` and write zero ledger rows.
5.2 `PropertyDoubleLettingCondition` (`LiveCondition`) SHALL re-verify at hold placement and commit time that no other active (`funded`, `arrived`, `disputed_pending_resolution`) letting holds the same `property_fingerprint` for an overlapping tenancy period.
5.3 `StateRulePackCondition` (`LiveCondition`) SHALL re-verify at commit time that the deed's fee percentages and extra charges still satisfy the active State Rule Pack version recorded on the deed.

## MG-R6. Dedicated Virtual Account (NIP) Checkout and CBN Honesty

**User story:** As a Nigerian tenant paying ₦1.2M+ in rent, I want to transfer to a dedicated virtual bank account via normal NIP bank transfer and see my hold confirmed automatically, with honest disclosure about custody.

6.1 `VirtualAccountInterface` SHALL define Paystack DVA-compatible virtual account issuance (`wema-bank` / `titan-paystack` / Providus partner) and idempotent `charge.success` webhook settlement into Kobo, shipping with a deterministic Sandbox driver and a Live HTTP adapter.
6.2 DUPLICATE webhook deliveries for the same payment reference SHALL be idempotent and SHALL credit the hold at most once (R4.6).
6.3 `/`, `/about`, and the Checkout screen SHALL explicitly state that live Naira custody operates through a CBN-licensed bank/trustee FBO partner and that sandbox mode moves zero real money (R17.1).

## MG-R7. Handover, Codes, Dispute, Receipt and Year-2 Renewal

**User story:** As a tenant, landlord, and agent, I want clear key handover with single-use codes, fair human dispute resolution, a stamped PDF receipt, and zero-agent Year-2 renewal.

7.1 WHEN the landlord confirms the flat is ready for handover, THE app SHALL call `PartyGate::apply(LogDispatch)` (`funded` → `dispatched`); WHEN keys are confirmed on-site at the flat, THE app SHALL call `PartyGate::apply(LogArrival)` (`dispatched` → `arrived`, starting the 48h inspection clock) and issue single-use 4-digit Release and Reject Codes to the tenant only via the package code issuer (R7, R19.5).
7.2 WHEN the agent (or tenant) submits the Release Code via `PartyGate`, `Warden::execute` SHALL atomically pay `rent_minor` to the landlord's locked payout account and `agency_fee_minor` to the agent (and platform fee if configured), reaching `completed_released`.
7.3 WHEN the agent (or tenant) submits the Reject Code via `PartyGate`, `Escrow` SHALL apply Row 18 (`reject_no_return`) → `completed_rejected_refunded`, refunding 100% of `rent_minor + agency_fee_minor` to the tenant and paying **₦0** to the agent.
7.4 WHEN the tenant opens a dispute in `arrived` with optional photo/video evidence via `PartyGate`, THE letting SHALL move to `disputed_pending_resolution` (clocks stopped, hold frozen); the human resolver SHALL allocate exact integer kobo summing to the remaining hold (R8, R19.6a).
7.5 WHEN a letting reaches `completed_released` or `resolved`, THE app SHALL generate a downloadable stamped PDF tenancy receipt (showing property, parties, masked payout account, amounts in Naira, and deed fingerprint) and SHALL schedule a **Year-2 direct renewal reminder** (30 days before expiry, ₦0 agent fee).

### Acceptance checks (MG-R1 to MG-R7)
- Package Row 18: `TransitionTable::rows()` has 18 rows; `DealState::CompletedRejectedRefunded::isTerminal()` is `true`; `reject_no_return` pays `buyer = item + carrier` and `carrier = 0` across randomized Eris inputs; `package-vocabulary` hook passes with zero MaiGida words inside `packages/warden-kobo/`.
- State Rule Packs: Kaduna and FCT responses carry `legal_status = platform_rule` (never `law`); FCT 12-month advance cap is `proposed_off` by default; Lagos refuses agency >10% (single agent), legal >10%, caution >0 and inspection >0, and `/about` includes the 2011 prime-area exemption footnote.
- Listings & 3-Path Proof: a 20-sec direct listing saves as `pending_verification`; all 3 proof options (Prepaid Meter, <90d Utility/Estate Bill, Camera-only GPS Live Video) verify and emit a deterministic `property_fingerprint`; a second overlapping hold on the same fingerprint is refused with 0 ledger rows; funding a direct listing flips `listings.status` to `held` and refunding/cancelling flips it back to `available`.
- Handover & Boundary: all deal state changes go exclusively through `PartyGate` and all money math uses `Money::add/sub/mul` (zero direct `Escrow::apply`, `Warden::approve`, or raw `*_minor` arithmetic); duplicate NIP webhooks credit the hold once.

## MG-R8. Draft-Only MCP (`/mcp/mai-gida`), WhatsApp Bot and 9-Move Heist

**User story:** As a tenant forwarding a shady agent's WhatsApp quote, I want a 3-second automated fee check and safe draft link that cannot ever approve or move my money.

8.1 `/mcp/mai-gida` SHALL run through `WardenKobo\Mcp\Http\Pipeline::for('mcp:mai-gida')` and expose exactly 5 read/draft-only tools: `check_rent_quote`, `draft_letting`, `get_letting_status`, `list_my_lettings`, `list_state_rule_packs`, plus `verify_ledger` (R20.9) and the `deal_rules` resource (R20.11).
8.2 EVERY invariant of R20.1–R20.16 SHALL apply: no MCP tool may approve, fund, mark keys ready, enter codes, release, reject, dispute, resolve, or alter payout accounts; enforced by Pest arch test and `mcp-draft-only` hook.
8.3 `POST /api/v1/webhooks/whatsapp` SHALL accept a WhatsApp Cloud API payload (and sandbox simulator payload), run `QuoteCheckService`, and return a plain-words fee audit + blocked-fee savings + `/l/{token}` draft link within 3 seconds.
8.4 `mai-gida` SHALL implement `BreakItAdapter` (`app/Deals/BreakItDemo.php`) with a ₦1,320,000 Kaduna Barnawa GRA vault (`₦1,200,000` rent + `₦120,000` 10% agency fee) so all **9/9 Heist moves** (`HEIST-R1`–`HEIST-R8`), including `HostileAgent` against `/mcp/mai-gida`, run live in `/console`.

## MG-R9. Invisible, Optional AI Helpers (Zero AI Slop)

**User story:** As an everyday Nigerian tenant or landlord, I want messy WhatsApp quotes, paper utility bills, legal clauses, and dispute threads handled cleanly without gimmicky AI chatbots or risking money math.

9.1 NO AI component SHALL compute money amounts, execute ledger postings, enforce fee caps, or change escrow states; AI outputs SHALL ONLY feed deterministic PHP validators (`StateRulePack`, `Kobo`, `Warden`).
9.2 NO user-facing UI screen SHALL display sparkle icons, "AI-powered" badges, or generic chat widgets.
9.3 EVERY AI helper SHALL sit behind a PHP interface with a deterministic zero-cost fallback driver (default in sandbox and CI):
  a. `QuoteParserInterface`: normalizes messy Nigerian English/Pidgin/Hausa WhatsApp quotes and pasted listings into structured fields (deterministic regex fallback).
  b. `BillExtractorInterface`: extracts owner name, address, and bill date from uploaded Option B utility/estate bills and flags bills >90 days old (deterministic metadata fallback).
  c. `DeedExplainerInterface`: produces 3 plain-language deed bullet highlights with an English / Hausa / Pidgin display toggle (deterministic template fallback).
  d. `DisputeSummarizerInterface`: generates a 3-bullet neutral evidence timeline for the human resolver on Screen 19; the human resolver makes 100% of the allocation decision (deterministic event-log fallback).

## MG-R10. REST API (`/api/v1/*`) and Isolation

10.1 `mai-gida` SHALL expose a JSON REST API under `/api/v1/*` authenticated via Laravel Sanctum Bearer tokens for Flutter mobile and web clients. Sign-up, sign-in, phone verification, payout accounts, parties, invites, inbox, and visible-deal scoping SHALL delegate directly to `packages/warden-kobo`'s existing `Accounts`, `Parties`, `PartyGate`, `Invites`, `Inbox`, and `MyDeals` services (never re-implementing package auth/party/inbox tables in the app, per `.kiro/steering/structure.md` and R21–R26).
10.2 EVERY monetary field in API payloads SHALL use integer kobo (`*_minor`) on write/storage (manipulated strictly via `WardenKobo\Kobo\Money`), accompanied by formatted Naira display strings; NO float SHALL carry money (R4.1).
10.3 NO Release Code, Reject Code, raw OTP, invite token, or Sanctum token SHALL appear in any log line, inbox message, audit row, or unauthorized API response (R7.4, R20.8).

### Acceptance checks (MG-R8 to MG-R13)
- MCP: `/mcp/mai-gida` registers the exact 6 tools in `McpRegistry`, uses `DraftGateway` only (never `Warden::` or `PartyGate`), rejects unknown fields by name, refuses JSON floats for Naira, and passes `mcp-draft-only` and `McpDraftOnlyArchTest`.
- Edge & Sessions: `GET /` runs zero DB queries, sets no cookie, and serves `Cache-Control: public, s-maxage=300, stale-while-revalidate=86400`; `GET /health/warm` runs `select 1` only and returns `204` with `s-maxage=120`; `SESSION_DRIVER=cookie` with `SESSION_ENCRYPT=true` and `warm.js` loaded async from app origin (`EDGE-R1`–`EDGE-R7`).
- Flutter & Web QA: `flutter test`, `flutter analyze`, `flutter build web --base-href /app/`, and `flutter build apk --debug` all pass; Playwright checks 1440, 1024, 390, and 360px with 0 console errors, 0 third-party hosts, ≥44px targets, and 0 references to WaybillSafe or InputRun.

## MG-R11. Flutter 23-Screen Mobile and Web App (`mai-gida/mobile/`)

11.1 `mai-gida/mobile/` SHALL be built with Flutter 3.50.1 (`Dart 3.14.0`) and compile cleanly to both **Flutter Web** (`flutter build web --base-href /app/`) and **Android APK** (`flutter build apk --debug`).
11.2 THE UI SHALL implement all **23 approved Tubali screens** (Onboarding & 3-Path Verification `01`–`05`, Explore & Post `06`–`08`, Quote Bot & Draft `09`–`11`, Lock, Deed, NIP Checkout & Keys Ready `12`–`15`, Handover, Keypad, Dispute, Resolver & Receipt `16`–`20`, Holds, Inbox & Settings `21`–`23`) matching `docs/ui/mocks/mai-gida.html`.
11.3 VISUAL CRAFT: Tubali Terracotta (`#8d3314`), Makuba plaster (`#f4ece0`), Kohl espresso (`#24160e`), Zazzau Green (`#15623a`), Crimson Stop (`#b42318`); Zankwaye pinnacles and carved Hausa clay diamond lattice; self-hosted Besley, Hanken Grotesk, and IBM Plex Mono; ergonomic thumb-zone bottom docks; 4-tab bottom nav (`Explore`, `Holds`, `Check`, `Inbox`); zero colored left-border stripes on Inbox cards; native inline rule strips (no icon-in-box AI cards); spring motion and `HapticFeedback`.
11.4 EVERY user-facing Flutter screen SHALL use plain Nigerian user copy — NO judge/ledger jargon (`Kobo`, `sha256`, `LedgerVerifier`) outside `/console` (R19.6).

## MG-R12. Web Surfaces and Single-Origin Deployment

12.1 `mai-gida` SHALL serve on one CloudFront origin (zero CORS):
  - `/` — EdgeCache Tubali marketing landing featuring real Flutter app screenshots and live `/wk/heist-total` counter;
  - `/about` — verified Nigerian legal citations (Kaduna 2018, FCT HB. 2839, Lagos LASRERA + 2011 exemptions) and CBN custody honesty;
  - `/l/{token}` — fast server-rendered guest preview for WhatsApp links with deep-link into `/app/`;
  - `/console` — Judge Console + 9-move Heist + Connect Your Own AI drawer (R20.20);
  - `/app/*` — static Flutter Web build served from S3 on the same origin;
  - `/api/v1/*`, `/mcp/mai-gida`, `/wk/*`, `/health/warm` — Laravel Lambda.
12.2 `mai-gida` SHALL deploy via `bin/deploy --app mai-gida --with osls` on the existing Aurora Serverless v2 cluster (database `mai_gida`), keeping total reserved-concurrency connections across all 3 apps (`3 × 24 = 72`) well below Aurora's `411` cap (R28.1).

## MG-R13. Independence and Safety Boundaries

13.1 `mai-gida` SHALL be an independent entry with NO links or references to WaybillSafe or InputRun in layouts, landing pages, copy, or mocks (R1.3 amended).
13.2 NO page SHALL make a runtime browser request to any third-party host (fonts self-hosted; uploads/assets on app origin or app S3 bucket only, R28.4).
13.3 ALL existing 17 Kiro hooks (`php .kiro/hooks/tests/run.php`) SHALL pass with zero edits to `.kiro/hooks/**`.

## Traceability

| requirement | design | tasks |
|---|---|---|
| MG-R1 | §1, §2 | M0.2, M0.3 |
| MG-R2 | §3, §4 | M1.1, M1.4 |
| MG-R3 | §3, §5 | M1.3, M3.3 |
| MG-R4 | §3, §6 | M1.2, M3.2 |
| MG-R5 | §4 | M1.2, M1.4, M2.4 |
| MG-R6 | §6 | M1.4, M3.4 |
| MG-R7 | §2, §4 | M1.5, M3.5 |
| MG-R8 | §7, §8 | M2.1, M2.2, M2.4 |
| MG-R9 | §9 | M1.2, M1.5, M2.1 |
| MG-R10 | §8 | M2.3, M4.1 |
| MG-R11 | §10 | M0.1, M0.5, M3.2–M3.6 |
| MG-R12 | §11 | M0.4, M3.1, M4.3 |
| MG-R13 | §11, §12 | M4.1, M4.2 |

## Change Record

| date | what | why | who |
|---|---|---|---|
| 26 Nov 2026 | Initial MaiGida spec created (`MG-R1`–`MG-R13`) covering Row 18, Verified Flats + External Bridge, Flexible 3-Path Property Proof, Invisible AI layer, 23 Flutter + Web screens, MCP & 9-move Heist. | Zero-deferral third showcase app for Kiroween 2026 + production foundation | owner |
