# MaiGida realism audit

Read-only audit, 28 Nov 2026. No code, mock or test was changed or run. Everything below comes from reading the files named; nobody ran the app on a device.

Surfaces read: `docs/ui/mocks/mai-gida.html` (20 phones), `mai-gida-browse.html`, `mai-gida-glass.html`, `mai-gida/mobile/lib`, `mai-gida/app`, `mai-gida/config`, `mai-gida/database/seeders`, `packages/warden-kobo/src/{Accounts,Escrow}` and `mai-gida/resources/views`.

Lens: a Nigerian tenant, landlord, agent and resolver on a mid-range Android on mobile data in Kaduna, Abuja, Lagos or Kano.

**Status tags.** VERIFIED means I read the code or mock line that does it. UNVERIFIED means it rests on real-world knowledge I could not check from the repo (legal points, Paystack codes, bank behaviour). Legal points need a Nigerian lawyer before any copy relies on them.

**Effort.** S is under a day, M is 1 to 3 days, L is more than 3 days. **Server data** says whether the fix needs a new endpoint or table.

---

## Top 5 by impact on a real deployment

1. **R-01 Bank picker** has 4 to 6 fixed banks and a preselected one. Opay, Moniepoint, Palmpay, microfinance banks and most commercial banks are missing, so many landlords cannot be paid.
2. **R-02 Name match** compares the bank account name to the profile name by exact string. Real bank names are `SURNAME FIRST MIDDLE` in capitals, and the mock itself puts "Alhaji" in the name. Honest landlords will be refused.
3. **R-04 Quote checker defaults to Lagos law** for any text that does not say Kaduna or Abuja. A Kano or Port Harcourt quote is judged under Lagos law. An unparseable quote also comes back "clean".
4. **R-06 One exact-amount transfer in 30 minutes.** Partial, split, late and over-paid transfers have no path, and the money the bank already took has no refund state.
5. **R-07 48-hour auto-release plus 72-hour dispatch refund**, both driven by app-only notices. A tenant who does not open the app in 48 hours pays the landlord in full. A flat starting in 2 to 3 weeks (the app's default is +14 days) hits the 72-hour dispatch refund before the landlord can honestly mark it ready.

---

## MUST FIX NOW

### R-01 Bank picker: too few banks, no search, fintechs missing
- **Where:** mock 04 (`mai-gida.html` "Access GTBank Zenith Kuda"); app `mobile/lib/features/verification/presentation/bank_kyc_screen.dart` lines 27-40 (6 pills, `_bank = 'access'` preselected); server `app/Services/Verification/SandboxBankIdentity.php` BANKS (6 keys) and `config/mai-gida.php` `paystack.bank_codes` (6 codes). **VERIFIED.**
- **Does:** shows 4 (mock) or 6 (app) pills. The server rejects any other bank key with `bank_unknown`. Display names for the settings line and lock screen come from a sandbox-only map (`settings/data/member_profile.dart:38`, `lock/data/letting_view.dart:128`, which carries the comment "sandbox bank keys only"), so any new bank would show as a raw key.
- **Why unrealistic:** Nigeria has about 25 commercial and merchant banks plus non-interest banks, hundreds of microfinance banks and payment service banks. Opay, Palmpay, Moniepoint and Kuda are the main account for many tenants and small landlords. Opay and Palmpay account numbers are the phone number without the leading 0, which a landlord may not know is a NUBAN at all. A Kaduna or Kano landlord is as likely to bank with Jaiz, TAJBank, Sterling, Fidelity, Union, Wema or Polaris as with the six shown.
- **Fix:** a server endpoint `GET /api/v1/banks` that returns the full list from Paystack `GET /bank?country=nigeria` (cached for a day), each with a code, a name and a type. In the app show the top 6 to 8 pills (Access, GTBank, Zenith, UBA, First, Opay, Moniepoint, Palmpay) and a **More banks** button that opens a searchable full-height sheet with type-ahead and a recent-banks row. Do not preselect a bank. Send the bank code, not an invented key. Keep the six sandbox fixtures but resolve any other code to a deterministic fixture so judges can still try it. Paystack bank codes I remember for Opay, Palmpay and Moniepoint are **UNVERIFIED**: read them from the API, never hard-code.
- **Effort:** M. **Server data:** yes (bank list endpoint and code mapping).

### R-02 Account-name vs NIN/profile name match is an exact string compare
- **Where:** `app/Services/Verification/SandboxBankIdentity.php` `sameName`, `PaystackBankIdentity::verify`, `BankIdentityService::resolve` (all lowercase and collapse spaces, then `===`). App hint text "Hajiya Amina Sani" (`sign_up_screen.dart:112`); mock 04/09 show "Alhaji Musa Bello". **VERIFIED.**
- **Does:** the resolved bank account name must equal the expected name character for character. The expected name comes from the profile, which is typed with titles.
- **Why unrealistic:** banks return `BELLO MUSA ALHAJI` or `MUSA BELLO` or `BELLO MUSA A.`, usually surname first, in capitals, with or without a middle name or title. Titles (Alhaji, Hajiya, Chief, Dr, Mallam) are never in the bank record. Hausa, Yoruba and Igbo names are spelled several ways (Mohammed/Muhammad, Abubakar/Abubakar). Long four-part names get truncated by banks. An honest landlord will be refused and cannot proceed.
- **Fix:** strip titles; compare as a set of name tokens, case-insensitive, ignoring order and initials; accept when at least 2 tokens (or all tokens of the shorter name) match; show the bank's name next to the typed name and let the landlord confirm "this is me"; send mismatches to a manual review queue instead of a hard refuse. Also ask for the name as it appears on the NIN slip.
- **Effort:** M. **Server data:** no new data. Needs a name-token matcher and a review state.

### R-03 NIN is collected but never checked; "verified" is stamped anyway
- **Where:** `BankIdentityService::verifyAndRecord` sets `nin_verified_at = now` and `status = verified`; `PaystackBankIdentity::verify` only resolves the NUBAN and compares names. App screen `bank_kyc_screen.dart:92` accepts any 11 digits, label "11-digit NIN", hint "NIN / BVN holder". **VERIFIED** by reading both drivers; no NIMC or BVN call exists in `app/`.
- **Why unrealistic and risky:** the product tells the tenant the landlord is "KYC verified" and "NIN matched". Nothing was matched against NIMC. BVN is also 11 digits, so the field cannot tell them apart. The sandbox honesty note covers fixtures, but the live driver would still stamp `nin_verified_at`.
- **Fix:** rename the live status to "bank name matched" until a real NIN/BVN verification provider is wired in; split NIN and BVN into a toggle; do not set `nin_verified_at` without a provider response; show the tenant "Bank name matched" and not "NIN verified".
- **Effort:** S (wording and status) then L (provider). **Server data:** yes for the provider later.

### R-04 Quote checker: Lagos law is the default for every other state, and unreadable quotes are "clean"
- **Where:** `mobile/lib/features/quotes/presentation/quote_checker_screen.dart:40-53` `_stateOf` returns Lagos when the text does not contain "kaduna", "abuja" or "fct". Server `QuoteCheckService::check` returns `verdict = clean` when `violations === []`, including when the parser found nothing. **VERIFIED.**
- **Does:** pasting "3 bed Kano, rent N600k, caution N100k" is checked as Lagos, so the user is told "Caution banned in Lagos" and "Lagos law" for a flat in Kano. A quote the parser cannot read (Pidgin, Hausa, "agreement fee", "service charge", "commission") shows clean.
- **Why unrealistic:** most real WhatsApp quotes are in Pidgin or mixed, name areas not states ("Gwarinpa", "Sabon Gari"), and use fee names the parser does not know.
- **Fix:** add a state picker (all 36 states and FCT, defaulting to a guess from the text and the area list) and fall back to `NG_DEFAULT`, never Lagos. When fewer than rent plus one fee was parsed, return verdict `unclear` with "We could not read these lines, check them by hand", not `clean`. Add parser words: agreement fee, commission, service charge, survey, documentation, "per month".
- **Effort:** M. **Server data:** a state and area gazetteer (see R-11).

### R-05 Rent period is assumed yearly; a monthly or half-yearly quote is read as annual
- **Where:** `app/Services/Quotes/RegexQuoteParser.php`: the first rent pattern needs "per year / per annum / yearly"; the fallback `rent (is) ₦…` takes any amount as the annual rent. No rent period exists in `CreateListingRequest`, `CreateLettingRequest`, the Flutter `agent_draft_screen.dart` (end date is always start plus one year minus a day, line 169) or the mocks. **VERIFIED.**
- **Why unrealistic:** in Kano, Kaduna, Jos and much of the North, and for many Lagos and Abuja flats and rooms, rent is quoted per month or per 6 months. "N80k per month" would be read as an annual rent of N80,000, so the legal fee and savings numbers are wrong.
- **Fix:** parse "per month / monthly / pm / p.m. / 6 months / half year / quarterly" and either convert to an annual figure with a visible "N80,000 x 12 = N960,000" line, or show "monthly rent: not supported yet, ask for the yearly price". Add a rent period field (12, 6, 3, 1 months) to the draft later.
- **Effort:** S for parser and warning, L for real multi-period lettings. **Server data:** later (period and instalments).

### R-06 Exact-amount, single transfer in 30 minutes; no path for partial, split, late or over-paid transfers
- **Where:** `app/Services/Payments/VirtualAccountService.php`: `LIFETIME_MINUTES = 30`; `settleChargeSuccess` returns `amount_mismatch` and credits nothing when the amount differs, and returns `account_expired` with the message "no money was taken in" after expiry. Mock 11 shows "29:45" countdown, "Zero card limit issues" and "confirms in ~15 seconds". App `checkout/presentation/nip_checkout_screen.dart`. **VERIFIED** for the code paths.
- **Why unrealistic:**
  - Most bank apps cap a single transfer or a daily total (often N100k to N1m for new users, USSD far lower), and a N1.3m to N3m rent is above many limits. Tenants split transfers or go to the branch.
  - Getting rent together (savings app, POS, family) takes longer than 30 minutes.
  - On a real transfer the bank has already taken the money. "No money was taken in" is untrue for a late or wrong transfer, and there is no ledger entry, status or refund queue for it.
  - A transfer fee, VAT and stamp duty are paid by the sender on top, so exact amounts also surprise people.
- **Fix:** accept partial credits into a per-letting pending balance (a hold of unfunded kobo) until the total arrives; extend the account life to 24 hours with a visible countdown that restarts on request; add states `underpaid`, `overpaid`, `paid_late` with an automatic refund task and an inbox notice that names the amount; change the expiry copy to "if you sent money after this, it will be returned"; put the daily-limit tip on screen 10 ("Banks limit big transfers, ask your bank to raise the limit before you start").
- **Effort:** L. **Server data:** yes (receipts table, refund task). Paystack's own handling of short and late payments is **UNVERIFIED**; check their docs.

### R-07 Auto-release after 48 hours of silence, and dispatch refund after 72 hours, both on app-only notices
- **Where:** `config/escrow.php` `windows_hours` (dispatch 72, pickup 48); `packages/warden-kobo/src/Escrow/PayoutPlanner.php:22` `[Arrived, pickup_expired] => payAll`, `[Funded, dispatch_expired] => refundAll`. Default start date is now plus 14 days (`agent_draft_screen.dart:147`). Notices go to the in-app inbox only (`SimulatedSmsGateway`). **VERIFIED.**
- **Why unrealistic:**
  - Tenants often pay 2 to 8 weeks before moving in, while the outgoing tenant is still inside, so the landlord cannot mark the flat ready within 72 hours.
  - A tenant who opens the app once a week, has no data, or is travelling will see the keys-ready notice after the 48-hour pickup window has already paid the landlord and agent in full. Checking power, water, borehole, gate and neighbours often takes days; tenants also paint or repair first.
  - There is no reminder at 24 and 4 hours, and no SMS or WhatsApp.
- **Fix:** start the windows from the tenancy start date, not from payment; lengthen pickup to 5 to 7 days; send a reminder at 50%, 80% and 95% of the window by SMS and WhatsApp (real channel), not in-app only; require one "I have received the keys" or "I need more time" tap to extend once by 48 hours before any auto-release.
- **Effort:** M. **Server data:** window config per letting; real SMS/WhatsApp provider.

### R-08 Property double-letting guard blocks legitimate multi-flat buildings, and does not guard completed tenancies
- **Where:** `PropertyVerificationService.php:49` uses the normalised meter number as the fingerprint; `PropertyDoubleLettingGuard::ACTIVE_STATES` is `funded, dispatched, arrived, disputed_pending_resolution`; mock 05 says "Blocks any second tenant paying on the same meter". **VERIFIED.**
- **Why unrealistic:**
  - Many Nigerian compounds, block-of-flats and "face-me-I-face-you" buildings run several tenants off one landlord meter or sub-meters, so one landlord cannot let two flats at once.
  - The guard stops overlapping tenancies only while a deal is `funded` to `arrived`. After release (`completed_*`) the same flat can be let again with overlapping dates.
  - The address fingerprint (option B/C) hashes the exact typed text `state|lga|street|unit`, so "12 Barnawa GRA" and "No. 12, Barnawa G.R.A." are two different flats.
- **Fix:** key the fingerprint on meter plus unit label; add `completed_released` to the guard until `tenancy_end_date`; normalise addresses (strip "No.", punctuation, "G.R.A." to "GRA"); allow a landlord to declare "several flats on this meter".
- **Effort:** M. **Server data:** unit table or label on the meter binding.

### R-09 Landlord-direct lettings (no agent) look unable to hand over keys
- **Where:** `LettingService::agentFor` only refuses a null agent when the agency fee is above zero; `HandoverService::keysReady` and the code entry (`submitRelease`) are for the agent actor; app keypad is "Only the carrier (agent) enters a code". Docs and mocks have an "Agent" role everywhere. **VERIFIED that agent-only actions exist; UNVERIFIED that a direct letting deadlocks end to end. Please test.**
- **Why unrealistic:** many tenants specifically look for "no agent" flats, and many landlords let directly.
- **Fix:** if there is no agent, make the landlord (or a named caretaker party) the carrier for key confirmation and code entry; prove with an end-to-end test of a zero-fee, no-agent letting through release.
- **Effort:** S to M (after testing). **Server data:** no.

---

## NEXT

### R-10 DisCo list covers 4 of 11 DisCos; prepaid only; meter holder rules are optimistic
- **Where:** `SandboxMeterVerifier::DISCO` and `VtpassMeterVerifier::SERVICE_IDS` (kaduna, abuja, ikeja, eko electric); app `property_proof_screen.dart:29-37` (3 pills: KAEDCO, AEDC, IKEDC; Eko missing in the app, present on server); mock 05 (3 pills); the VTpass call hard-codes `'type' => 'prepaid'`. **VERIFIED.**
- **Why unrealistic:** Kano (KEDCO), Jos (JED), Ibadan (IBEDC), Enugu (EEDC), Port Harcourt (PHED), Benin (BEDC), Yola (YEDC) and Aba (APLE) are missing. Many flats have a postpaid meter, a band-based bill, or no meter ("estimated billing", compound meter, generator only). The meter is often registered to the developer or a former owner, a relative, or the estate. Meter name matching the landlord (mock 05 "Registered to Alhaji Musa Bello") will fail often.
- **Fix:** all DisCos from VTpass's list with a state-aware default; prepaid or postpaid switch; accept "meter is not in my name" with an alternative proof (utility bill, tenancy agreement from head landlord, C of O, deed of assignment, power of attorney for diaspora owners) and a reviewer; show a "no meter" option that leads to option B/C.
- **Effort:** M. **Server data:** yes (DisCo list; extra proof types in `PropertyProofType`, which now only has meter, bill and live video).

### R-11 State rule packs: 3 states plus a default; 'state' is free text on some forms
- **Where:** `database/seeders/StateRulePackSeeder.php` (KD, FC, LA, NG_DEFAULT); explore/post flows show only Kaduna, Abuja, Lagos pills (mock `mai-gida-browse.html`, `post_flat_screen.dart:45`); `CreateListingRequest` requires `state` to exist in `state_rule_packs` (so a Kano listing fails validation); `BillVerificationRequest` takes any string up to 16 characters; property proof screens default a text box to "KD" and ask the user to type a state code (`property_proof_screen.dart:42,50`). **VERIFIED.**
- **Why unrealistic:** a Kano, Ibadan, Port Harcourt, Enugu or Jos landlord cannot post. A person typing a state code is likely to type "Kano" or "Lagos" and be refused.
- **Fix:** a 36 states plus FCT picker (searchable) that maps to a pack or to `NG_DEFAULT`; add a LGA/area list per state later; seed all states with `platform_rule` defaults and flag them "default rule, not state law". Lagos Tenancy Law 2011 and other state tenancy laws also limit advance rent; the Lagos pack has `advance_rent_months_cap = null` (the legal content is **UNVERIFIED**, take it to counsel).
- **Effort:** M. **Server data:** yes (states and LGAs).

### R-12 Agency fee only flagged when typed as a percentage
- **Where:** `QuoteCheckService::check` raises `agency_over_cap` only when `agency_pct` is parsed; an absolute "agency N500,000" on N1m rent (50%) is not checked. Same for legal fee. The post-flat form accepts `agency_fee_minor` with no pack check in `CreateListingRequest` (the pack check happens at listing-service level per the api-gaps note; I did not trace it). **VERIFIED for the quote checker; UNVERIFIED for the listing path.**
- **Fix:** when an amount and rent are both known, compute the percentage and flag it. Also parse "10% of rent", "one month rent", "two months".
- **Effort:** S. **Server data:** no.

### R-13 Phone number handling
- **Where:** `packages/warden-kobo/src/Accounts/PhoneNumber.php`: accepts 8 to 15 digits; a leading 0 becomes +234; "+2340803…" (the common typo of +234 plus a leading 0) and 234 without "+" are accepted as given. Sign-up hint "0803 442 1908" (`sign_up_screen.dart`). App label says "Nigerian phone". OTP: "Sending SMS code…". **VERIFIED.**
- **Why unrealistic:** Nigerian mobile numbers are 11 digits starting 070, 080, 081, 090 or 091 (or +234 and 10 digits). "+2340…" would create an unreachable account and a landlord phone that no agent can match. People type "0803 442 1908", "08034421908", "+234 803 442 1908", "234803…" and numbers with spaces from WhatsApp copy-paste. Two SIMs per person are common. SMS delivery on MTN, Airtel, Glo and 9mobile is slow or blocked on DND lists; WhatsApp is often more reliable.
- **Fix:** normalise `+2340…` to `+234…`; validate NG mobile length and prefix; offer the OTP by WhatsApp or voice call after 30 seconds; show a clear resend countdown; match invites on the normalised number.
- **Effort:** S (validation), M (second channel). **Server data:** provider.

### R-14 Names, long names and fonts
- **Where:** bundled fonts `mobile/assets/fonts/*-latin-*.ttf` are Latin subsets. I parsed their cmap tables: none contains the Hausa hooked letters ɓ ɗ ƙ ƴ, the Yoruba dots-below ẹ ọ ṣ, or the Igbo ị ụ ṅ, though the combining acute and grave marks are present. The Hausa deed text in `deed_highlights.dart` contains none of these letters (grep found no match), so Hausa is currently written without them. Sign-up allows any length name; text is single-line `maxLines: 1` with ellipsis in several headers (`tubali_screen_head.dart:68,78`). **VERIFIED.**
- **Why unrealistic:** Hausa without ƙ, ɗ, ɓ is misspelled ("kudi" is fine, but "ƙofa", "ɗaki" and "ɗan" are not). Any name typed with those letters or with Yoruba dots (Ọlábísí, Ṣọla, Ẹniọlá) renders as a fallback glyph or a box on a phone that lacks the font. Four-part names and titles (Alhaji, Hajiya, Barr., Engr., Chief, Mallam) are truncated.
- **Fix:** ship a font subset with Latin Extended Additional (U+1E00-1EFF), Latin Extended-B (ɓ ɗ ƙ ƴ) and the combining marks, or a full Noto Sans fallback; let names wrap to two lines in lists; store a "display name" plus the "name on bank" separately.
- **Effort:** S to M. **Server data:** no.

### R-15 Hausa and Pidgin cover three deed sentences only
- **Where:** `lock/data/deed_highlights.dart` (en/ha/pcm for the three deed highlights only); every other screen string is English; no Yoruba or Igbo. No `intl` or l10n in `pubspec.yaml`. **VERIFIED.**
- **Why unrealistic:** the stated users include Kaduna and Kano tenants and landlords where Hausa is the first language; fee warnings, the 48-hour window, the codes screen and refund notices are exactly what a nervous first-time user needs in plain words.
- **Fix:** move strings to ARB files with en, ha, pcm first (yo, ig later); translate the safety screens first (screens 06, 10, 11, 13, 14, 15, 19); get a native review.
- **Effort:** L. **Server data:** no (server messages need codes or keys).

### R-16 Offline, retries and slow networks
- **Where:** `core/network/dio_client.dart` has 20 s connect and 25 s receive timeouts and nothing else; `pubspec.yaml` has no connectivity, cache or queue package; no retry or resumable upload; photo picker `listing_photo_picker.dart:32` uses `imageQuality: 80` with no max width or height (a modern phone's photo is 3 to 8 MB), up to 6 photos in `post_flat_screen.dart`. Token in `flutter_secure_storage`. **VERIFIED.**
- **Why unrealistic:** on a 3G or weak 4G connection a post with six originals is 20+ MB and will time out and lose the form; a transfer confirmation or code entry that times out leaves the user unsure if the action happened.
- **Fix:** resize to 1280 px, JPEG about 70 percent, per-photo upload with retry and progress; make every money-adjacent POST idempotent (the server already uses keys for escrow events, see `HandoverService::key`) and reuse the key on retry; cache the last lettings list and inbox so the app opens offline; show "Checking... still trying" rather than an error after a timeout.
- **Effort:** M. **Server data:** no.

### R-17 Tenant refuses or cannot give the code, and the dispute reasons are too few
- **Where:** `app/Services/Disputes/DisputeReason.php` (3 reasons: another tenant inside, keys do not open, flat does not match photos). Mock 15 is the same. **VERIFIED.**
- **Why unrealistic:** common real problems are no light or water, the outgoing tenant has not left, the landlord asks for extra cash on the doorstep ("something small"), wrong flat number, unpaid service charge or electricity debt, structural damage, wrong agent. The tenant being unreachable or refusing to read the code is unhandled apart from the auto-release in R-07.
- **Fix:** add reasons: no power or water, flat not vacated, landlord or agent asked for extra money, wrong unit, other (free text, voice note); require the evidence photo only when feasible (low light, no data); give the resolver an SLA message and a phone call step.
- **Effort:** S to M. **Server data:** enum and copy.

### R-18 Agent trust: no agent KYC, no registration check, code can be pressured out of the tenant
- **Where:** sign-up has only name, phone, password and a role pill (Tenant, Landlord, Agent); `CarrierLinks` is the only agent link (landlord accepts an agent); the keypad flow depends on the tenant reading the code to the agent. **VERIFIED.** Agent fraud scenarios themselves are **UNVERIFIED** (reasoned from the flow).
- **Why unrealistic:** the agent is the weak link in real rentals: fake agents, agents who collect "inspection fees", agents who press a tenant to read the release code before the keys are tested. No agent payout account name check, no ESVARBON/NIESV or agency name field.
- **Fix:** agent profile with NIN match and payout account like the landlord; optional professional registration number; show the tenant the agent's verified name on the invite and on the keys screen; copy: "Never read the code until you have used every key", with a 10-second delay before the code is shown; log the agent's location at code entry only if the user consents.
- **Effort:** M. **Server data:** yes.

### R-19 Money entry and display
- **Where:** `core/format/naira.dart` `minorFromNairaInput` accepts digits only after stripping commas and "₦"; "1.2m", "1,200,000.00", "N1.2 million", or spaces return null. Explore filter chips "Any ₦1m ₦1.5m ₦2.5m ₦4m" (mock `mai-gida-browse.html`). `CreateListingRequest` allows `rent_minor` min 0 and no upper limit. **VERIFIED.**
- **Why unrealistic:** Nigerians type "1.2m", "1,200,000.00", "N1.2m", "1m5". Rents range from about N150,000 for a Kano room or self-contain to N5m to N20m+ in Lekki, Ikoyi or Maitama; the budget chips top out at N4m and a "₦0" rent would be accepted.
- **Fix:** accept `k`, `m`, "million", decimals, spaces and a trailing ".00"; show the parsed amount back in words ("N1,200,000, one million two hundred thousand naira") before submit; sensible bounds (for example N20,000 to N100m) with a confirm for outliers; budget chips by state (Kano lower, Lagos higher) or a free range slider.
- **Effort:** S. **Server data:** no (a server min and max rent rule is nice).

### R-20 Location data entered by hand
- **Where:** `property_proof_screen.dart:337` "GPS latitude" and a longitude text box (parsed `double.tryParse(...) ?? 0`); `config/mai-gida.php` `geo.bounds` has boxes for 3 states and fails closed elsewhere (`CityBounds::contains` returns false). Free-text state and LGA fields. **VERIFIED.**
- **Why unrealistic:** nobody types GPS coordinates; `?? 0` turns a typo into (0, 0). Many addresses are "Behind the market, near the mosque", compounds without a street number, new layouts that are not on maps, and phone GPS in a built-up area is often off by 50 to 300 metres. Outside Kaduna, FCT and Lagos, the live video proof always fails.
- **Fix:** read GPS from the device with its accuracy value and refuse above a stated limit with a "go outside" hint; make landmark text a required field; use a gazetteer or a coarse state-level box for every state; accept a WhatsApp location pin as an alternative.
- **Effort:** M. **Server data:** yes (bounds for all states).

---

## LATER

### R-21 Tenancy start dates and term
App `agent_draft_screen.dart:143-169` defaults the start to +14 days and fixes the end to one year less a day. Real tenancies often run 1 year or 2 years, start on the 1st, and have a grace or "free months" arrangement. Fix: term choice, start-date presets, validation that the start is not in the past or more than 6 months away. Effort S. Server data: no.

### R-22 Caution, legal and agency norms per state
Caution deposit is refused only in Lagos (`refuse_caution_deposit`); other packs accept any size. Norms I know (UNVERIFIED): agency about 10 percent, legal/agreement about 10 percent, caution varies (often 10 to 20 percent), service charge is large in Abuja estates, many landlords also charge the agent. Fix: have a lawyer review each pack, add a service charge field, show per state "typical, not law" ranges and a plain "you can ask for a receipt for each fee". Effort M. Server data: yes.

### R-23 Shared compounds and "face-me-I-face-you"
Address model is `street_address` plus `unit_label` (max 240 and 60 characters). It has no landmark, area, "room 3 of 8" or compound name field, and no room-and-parlour, self-contain, boys quarters or BQ type (the parser knows "self con" and "roomself" but the app form only has bedrooms). Fix: property type picker and a landmark field. Effort S to M.

### R-24 Low-RAM and cheap-phone rendering
The glass mock (`mai-gida-glass.html`) uses `backdrop-filter: blur(16px) saturate(1.5)` in 5 places and has `prefers-reduced-transparency` and `@supports` fallbacks, but its own note says Flutter has no reduce-transparency flag and needs a platform channel. The app (`mobile/lib`) has no `BackdropFilter`, so this is a risk only if glass ships. The app also paints a dotted texture on every screen (`PlasterDotsPainter`) and a lattice frieze (`tubali_painters.dart`). Not measured. Fix: keep glass behind an in-app "Lite mode" default on for devices with 3 GB RAM or less (checked at startup) and test on a 2 GB Android Go phone. Effort S to M. Server data: no.

### R-25 Text size and accessibility
App is a fixed 390 px column on wide screens (`app.dart:24`). I found no `TextScaler` handling or tests with large system text; several single-line headers use ellipsis. Not tested. Fix: test at 1.3x and 2.0x system text, allow wrapping, check tap targets (48 dp) and contrast on the brass and plaster colours. Effort M.

### R-26 Receipt wording and "stamped"
`StampedReceiptPdf` draws a "MaiGida stamp" and mock 17 says "Stamped". Nigerian tenancy stamp duty is a government duty and a MaiGida graphic is not it. Fix: call it "MaiGida receipt" and say it is not a stamped tenancy agreement, or link to the real e-stamping service. Wording is UNVERIFIED legal; effort S.

### R-27 Sandbox and escrow honesty copy
Mock 11 shows "PROVIDUS BANK · ESCROW HOLD", "Held in licensed trustee partner account" and "confirms in ~15 seconds"; the app's checkout screen has the line "Sandbox: no real money moves" (`nip_checkout_screen.dart:183`). The landing and about pages say live custody needs a CBN-licensed partner. Risk: a screenshot of mock 11 reads like a live bank and a named partner. Fix: keep "SANDBOX" watermark on every payment surface and remove the named bank and the 15-second promise from the mock. Effort S.

### R-28 Time and calendar
Clock is the app's `Clocks::forWorkspace` and the sandbox uses WAT; Nigeria has no DST so that is safe. Payment cut-offs, bank holidays and weekend NIP delays are not shown. The 30-minute countdown is a client countdown against server time; clock drift on cheap phones was not checked. Effort S.

### R-29 Resolver realism
Resolver screen (mock 16) assumes the human resolver can read evidence photos and decide quickly. No SLA, no phone call step, no evidence from the landlord side, no rule for partial refunds beyond the allocation inputs. Fix: SLA text, a two-sided evidence request, and a standard split guide. Effort M.

---

## Not checked

- Nothing was run on a device, an emulator or a browser. No tests, no gate, no PHP or Flutter command except small file parsing (font cmap tables) for R-14.
- The `web pages` (`resources/views/landing.blade.php`, `about.blade.php`) were read for honesty copy only, not for layout, performance or translation.
- The listing-creation path for agency caps (R-12), the no-agent handover (R-09) and Paystack/VTpass real behaviour were not traced or tested.
- Legal statements (Lagos tenancy law, LASRERA, Kaduna law, FCT bill, stamp duty, advance rent caps) and bank, Paystack and DisCo facts that I recalled from general knowledge are marked UNVERIFIED and need a lawyer or a provider check.
- `docs/ui/mocks/waybill-safe.html` and `input-run.html` are other products and were not read.
