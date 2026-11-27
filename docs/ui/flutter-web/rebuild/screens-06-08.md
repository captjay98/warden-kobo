# MaiGida Flutter: screens 06, 07, 08 against the phone mock

Authority: `docs/ui/mocks/mai-gida.html`, phones `s06` Check Quote, `s07` New Letting, `s08` Shareable Invite (guest view), 390 px.
Local only, nothing pushed, no APK. Flutter 3.47.1 (`~/fvm/versions/3.47.1/bin`).
Checks: `flutter analyze` no issues; `flutter test` 60 passed (the whole suite, including the sibling's tests; the 06-08 files hold 6 + 10 tests).
Web rebuilt with `--base-href /app/` into `mai-gida/public/app`, driven as the agent `08030000003` on a server at `http://127.0.0.1:8211/app/`.

**Server note.** `:8210` answers 500 (`relation "cache" does not exist`: `.env` has `CACHE_STORE=database` and no migration creates that table). I did not touch `.env` or the database. I served the same code on `:8211` with `CACHE_STORE=file` (`cd mai-gida/public && CACHE_STORE=file php -S 127.0.0.1:8211 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`).

PNGs (untracked, gitignored) beside this file, pairs: `s68-mock-s06/s07/s08.png` next to `s68-app-06.png`, `s68-app-06-rent.png`, `s68-app-06-kaduna.png`, `s68-app-07.png`, `s68-app-07-sent.png`, `s68-app-07-15.png`, `s68-app-08.png`. The 06 and 08 states came from real calls to `/quotes/check` and `/listings/import`; the 07 state from a real `POST /listings` and `POST /lettings` (draft `MG-KD-35EA61`, agent as listing owner, tenant `08030000001`).

Files: `lib/features/quotes/presentation/quote_checker_screen.dart`, `lib/features/lettings/presentation/{agent_draft_screen,shareable_invite_screen,mock_parts}.dart`, `lib/features/lettings/data/letting_models.dart` (two optional fields on `InviteShare`), tests `test/features/quotes/quote_screen_test.dart`, `test/features/lettings/lettings_screens_test.dart`.
Note: the sibling's commit `de51478` swept in my first versions of `mock_parts.dart`, `agent_draft_screen.dart`, `quote_checker_screen.dart` and `letting_models.dart` (its `git add` raced my edits). Later edits are in my own commit.

## Local widgets to promote (built in `mock_parts.dart`, not in `lib/core/widgets`)

`MockKv` (`.kv`), `MockChip` (`.chip`, ok/brass/stop), `MockDock` (`.p-dock`: button, then the 12 px caption under it; `TubaliThumbDock` puts helper text above), `MockTextArea` (`.field textarea`), `gap10` (`.card-pad` 10 px grid), `ThousandsFormatter` (types `1200000` as `1,200,000`), plus `InvitePropArt` (`.prop-art`) in the invite file.

## 06 Check Quote

Done: red header with the chat icon and a state pill; one card with a multi-line paste box (min 84 px, 14/1.4); result block under it with a hairline; one row per refused fee with a stop chip; strip "Saves you ₦X in blocked fees / Same check runs via MaiGida WhatsApp Bot & MCP."; one CTA "Turn into safe MaiGida hold" with the caption "Powered by check_rent_quote · draft-only, never moves rent". The check runs by itself 700 ms after typing stops (the mock shows it live). Content is bottom-aligned like the mock.

Remaining differences:
1. **No "Legal MaiGida total ₦2,750,000" row and no per-fee amounts** ("Agency 15% (₦375,000)"). `POST /quotes/check` returns only `verdict`, `violations[{code,message}]` and `blocked_fees_minor`; the parsed amounts are stored server-side but not returned. Rows show the server's own sentence instead ("Agency fee of 15% exceeds the Lagos State cap of 10%."). Not faked. Needs an API change to return the parsed lines.
2. **Chip wording differs**: "Over the cap" / "Refused here", not "Over 10% Lagos law" / "Banned in Lagos". Chips are chosen by violation code; the API has no short label or legal status.
3. **Numbers differ from the mock on the same text.** On the mock text the server answers "Saves you ₦15" (`s68-app-06.png`); on a text with explicit "per year" and Naira amounts it answers ₦390,000 (`s68-app-06-rent.png`). The parser (`RegexQuoteParser`) does not read "₦2.5M" or "(₦375k)". The mock's ₦340,000 is not reproducible. The server's Lagos rules refuse inspection fees but do not refuse caution deposits, so the mock's "Caution + inspection ... Banned in Lagos" is not what the server says.
4. The app shows no state picker; the head pill shows the state by a keyword match on the paste (Kaduna, Abuja/FCT, else Lagos, the mock's pill). Marked `shortcut:` in code.
5. The CTA does not create a hold. It calls `POST /listings/import` and opens the invite (screen 08). The mock turns the button green with "Draft created · ₦2,750,000 ✓"; the app navigates instead. No hold is placed by this screen.
6. The old "Import a pasted listing" secondary button and the "Imported listing" card are gone (the mock has neither); the import is the CTA.
7. Textarea shows the red focus border while typing (the mock screenshot is unfocused). Naira glyph and fonts come from the shared theme.

## 07 New Letting

Done: Agent pill; Kaduna/Abuja/Lagos equal-width pills (dark when chosen); card with "Annual rent" as a big mono figure typed in place (grouped as you type), "Your fee" in red, 10% / 15% / + Caution chips (red when chosen), and the inline rule strip; one CTA "Send to landlord to lock" with "Guarantees your 10% payout the second keys are accepted" (the percent follows the chip). The strip title matches the mock's compliant copy per state ("Kaduna · 10% cap (platform rule, not law)", "Lagos · 10% cap (law)"). It turns red with the server's sentence when the numbers break the pack (`s68-app-07-15.png`).

How it is wired (the mock fields have no draft endpoint of their own): the rule strip calls `POST /quotes/check` with the numbers as a one-line quote ("Rent ₦1200000 per year, agency fee 15%"), debounced; Send runs the same check first, then `POST /listings` (state, rent, fee = rent x chosen percent in whole Naira, caution), then `POST /lettings` (listing id, tenant phone, start date, end = one year later). An over-cap fee stops before anything is published.

Remaining differences:
1. **Extra fields the API requires and the mock lacks**, in a second card: the flat's name, city, street address, tenant's phone, tenancy start date (end date is derived: one year). Without them `POST /listings` and `POST /lettings` are refused. The rent figure is also a text box where the mock shows a fixed number.
2. **"Your fee" is computed in the app** (rent x 10 or 15 %, integers). `POST /listings` takes `agency_fee_minor` as an amount, so the app has to send one. The cap is still applied only by the server. Marked `shortcut:` in code.
3. **"+ Caution" opens a caution amount field** (the API needs `caution_minor`; the mock has a bare toggle). The server's Lagos pack does not refuse caution, so the mock's red "caution fees prohibited" state is not produced; only an over-cap agency fee turns the strip red.
4. **The mock's red/brass split is not reproduced.** Mock: Lagos violation = red "Illegal under Lagos law", Kaduna/Abuja over cap = brass "Platform rule (not law)". The check API returns no legal status, so every violation is red with the server's sentence.
5. **"Send to landlord to lock" has no landlord step.** `POST /lettings` makes the signed-in listing owner the landlord (`LettingLookup::draftRequest`), so an agent who drafts from this screen becomes the landlord of that letting. A landlord-with-agent flow needs the landlord to own the listing. Not changed (outside this item); worth a decision.
6. A refused draft after the listing was published leaves the listing published (no delete endpoint). The pre-check makes this rare (a cap breach is caught first); a refusal for other reasons (for example an unknown tenant phone) still does.
7. No shake animation on a blocked strip, no haptic (the mock has both).
8. The page is taller than the phone (two cards), so the dock sits over the lower fields until you scroll; the mock has one short card.
9. After a successful send the button becomes "Go to My Lettings" (the mock has no such state).

## 08 Shareable Invite (guest view)

Done: header with the link icon; one card with the 118 px picture (the mock's SVG drawn in a painter: sun, red house, three peaks, dark door) and a dark tag top left, the lattice, a serif 19 px headline, the amount row in mono, the "Protected until you test the keys" strip; CTA "Review & claim with your phone" with "No payment happens on this screen". The tag is clipped with an ellipsis at 300 px.

Remaining differences:
1. **Headline, tag and strip detail are not "Alhaji Musa Bello verified this house" / "2-Bed Flat · Barnawa GRA" / "Meter 4501-8829-310 verified · 0 other tenants".** No API returns the verifying landlord, the meter or a tenant count for an invite; the guest preview `/l/{token}` is server-rendered HTML with no JSON. The app shows what the invite carries: the listing or paste title as the headline (an import's title is the first 80 characters of the paste, so it can read like a sentence), the location on the tag when the import found one, and a generic strip detail. Nothing is invented.
2. **Amount label.** Mock: "Annual rent + 10% fee ₦1,320,000". App: "Annual rent ₦1,200,000" for a paste, "All-in, year one" for a listing invite (`totalYearOneDisplay`); the label says what the number is.
3. **Not in the mock: two small buttons "Copy WhatsApp message" and "Copy link"** under the caption, and the caption turns into the copy confirmation. Without them the person who made the invite cannot send it. Delete them if the guest view must be pixel-pure and share from elsewhere.
4. The picture is one drawing for every flat (no listing photo exists on an invite). Marked `shortcut:`.
5. "Review & claim with your phone" goes to sign-up (`/auth/sign-up`). A signed-in member is redirected on by the router; the claim itself (binding the invite to the guest's phone) is not built.
6. A cold open of `/invite/:token` with no route extra shows only "A MaiGida-protected flat" (no API to look the token up).

## Not checked

Safari and a real device; widths other than 390; dark mode; the 06 check against a parser that reads "₦2.5M"; the `/l/{token}` web page itself (not part of this item).
