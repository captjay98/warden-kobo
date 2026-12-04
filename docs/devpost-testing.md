# Testing instructions for judges (Devpost)

## What you need

- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net
- MaiGida (third app): https://d1ss7755fxbn4f.cloudfront.net/app/ See "MaiGida" below.
- Access code (WaybillSafe and InputRun): `<judge code: see the private field>`
- Access closes on 30 Jan 2027 00:00 UTC. Each app takes up to 200 judge accounts.
- The first request after a quiet spell can take up to about 20 seconds while the database wakes. The page says so; wait and it continues.

## Judge sandbox (about 5 minutes)

**Start here in 3 steps** (the same three lines sit on the access screen of each app):

1. Enter the access code (`<judge code: see the private field>`).
2. Create your account with a name and a password. Each app needs its own sign-up, with the same code.
3. Click **New deal** (WaybillSafe) or **New order** (InputRun), then open **Break It**.

The full walk-through follows.

1. Open an app and choose "Enter the sandbox". Enter the access code, a name and a password. Each app needs its own sign-up; the same code and the same name work in both.
2. You land on the judge console with your own workspace and a seeded sample deal. Nothing you do touches another judge.
3. Use the role tabs to walk a deal: create, approve, dispatch, arrive, then the buyer reveals the Release Code and the driver enters it. (WaybillSafe: Online vendor, Buyer, Motor Park Driver, resolver. InputRun: AI Buying Agent, Farmer, Feed Mill, Haulage Truck Driver, Platform Arbiter.) The buyer's codes note in the drawer bar is for this browser tab only; a reload clears it.
4. **Time Machine**: add 24, 48 or 72 hours to watch a deadline fire. It moves only your workspace's clock.
5. **Break It**: run each scenario (duplicate webhook, double release, price changed after approval, payout account swapped after approval, Hostile agent). Each shows a naive wallet next to Warden + Kobo, with figures read from database rows.
6. Optional, **Connect your own AI**: open the drawer, name the connection, generate the token, set `WK_MCP_TOKEN` to it and paste the Kiro, Claude Code or generic snippet into your MCP client. Ask it to quote a deal (WaybillSafe) or compare offers (InputRun), then watch **AI activity**. Your AI can draft. Only you can approve. Only Warden can pay.
7. **Ops panel**: press it on the console's drawer bar to open `/ops` for your own workspace. Overview shows the KPI strip and the ledger integrity card (BALANCED, or DRIFT with the deal refs; **Re-verify Now** runs it again). Escrows shows each deal's timeline, parties and ledger rows; Ledger has the tape and a CSV export; the last tab is the app's own (Carriers & Links, Suppliers & Catalog, or Listings, KYC & Refunds). The staff accounts below open the same `/ops` directly. A plain member, a guest or any Bearer token is refused.

## The real app with two browsers (members)

On the home page of either app choose Sign up (a name, a phone number and a password; no email). The text message is simulated: your verification code is in your in-app **Inbox**, so open the Inbox and type the code on the verify page.

1. Browser A: sign up as the vendor (WaybillSafe) or the farmer (InputRun). Browser B (a private window): sign up as the buyer in WaybillSafe. In InputRun the farmer asks the agent to draft an order.
2. Draft the deal, copy the buyer link, open it in Browser B, approve the exact terms.
3. The vendor or mill records dispatch; the driver (invited by phone, accepted in their Inbox) logs arrival; the buyer shows the codes and the driver enters the Release Code. "My deals" (WaybillSafe) and "My orders" (InputRun) show each person only their own deals.
4. Members can also use **Connect your own AI** from their profile page.

## Sample staff logins (private testing field only)

The phones below are the ones in each app's `config/warden-kobo.php` (`staff` list); `php artisan warden:staff` creates the accounts in the live workspace on every deploy. Passwords are never written in this repository. Each one is read from the environment variable named in the last column (an SSM secret on the deploy), and the values for the two deployed apps are in the private field.

| App | Account | Phone | Password |
|---|---|---|---|
| WaybillSafe | Origin park staff (Jibowu) | 08030000101 | env `STAFF_PASSWORD_ORIGIN`; value in the private field |
| WaybillSafe | Destination park staff (Kawo) | 08030000102 | env `STAFF_PASSWORD_DESTINATION`; value in the private field |
| WaybillSafe | Dispute resolver | 08030000103 | env `STAFF_PASSWORD_RESOLVER`; value in the private field |
| InputRun | Kano Feed Mill staff (Sample Feed Mill) | 08030000201 | env `STAFF_PASSWORD_MILL`; value in the private field |
| InputRun | Haulage truck driver | 08030000202 | env `STAFF_PASSWORD_HAULAGE`; value in the private field |
| InputRun | Platform arbiter | 08030000203 | env `STAFF_PASSWORD_ARBITER`; value in the private field |
| MaiGida | Verification Desk (origin, Kaduna) | 08030000301 | env `STAFF_PASSWORD_ORIGIN` |
| MaiGida | Handover Desk (destination, Kaduna) | 08030000302 | env `STAFF_PASSWORD_DESTINATION` |
| MaiGida | MaiGida Dispute Resolver | 08030000303 | env `STAFF_PASSWORD_RESOLVER` |

## MaiGida (third app)

MaiGida is the third app on the same package: a tenant locks rent into a hold, an agent hands over the keys, and the tenant's codes decide release or refund. It is live at https://d1ss7755fxbn4f.cloudfront.net/app/ (deployed 2 Dec 2026, AWS us-east-1). No access code is needed: on the Sign In screen press **New here? Create an account** (or open https://d1ss7755fxbn4f.cloudfront.net/app/#/auth/sign-up), sign up with a name, any Nigerian phone number and a password, then enter the verification code from the in-app Inbox (the SMS is simulated). The staff accounts in the table above exist on the live site too, with passwords from the private field. The same Flutter web app also runs locally, served by the Laravel app at `http://127.0.0.1:8210/app/` (built into `mai-gida/public/app` by `bin/build-flutter-web`), with the dev database `wk_dev_mai_gida`. `bin/deploy --app mai-gida --check-flutter` refuses a stale or missing build.

Sample members in the local database (not on the live site). Sign in with the phone and the shared local password:

| Phone | Person | Role |
|---|---|---|
| 08030000001 | Amina | Tenant |
| 08030000002 | Landlord Musa | Landlord |
| 08030000003 | Agent Bala | Agent (also linked as a caretaker to Musa and as an agent to Ngozi in the dev data) |
| 08030000004 | Landlord Ngozi | Landlord |
| 08030000005 | Hauwa Arbiter | Dispute resolver |

The password is not written here. It was set by hand on those local accounts, and the committed browser scripts use it as the default `pw` argument of `signIn` in `docs/ui/flutter-web/rebuild/fix-9/lib.mjs`. On a fresh database, create members with `warden:member` and grant the resolver role with `warden:grant`, as `docs/ui/flutter-web/rebuild/dispute-backend.md` describes. The three MaiGida staff accounts above come from `mai-gida/config/warden-kobo.php` and take their passwords from the environment.

What is in the MaiGida build:

- 20 phone screens at 1:1 with their mocks in light and dark. Round 8 listed three A items (the command bar, stale panes after an action, new codes on every open of Test the keys), fixed in fix 9, and round 9 found no A items (it did not re-test the command bar). Round 9 graded 16 of the 20 screens as A and 4 as B because their live data or state differs from the mock.
- A desktop web shell (top bar and bottom dock).
- Listing photos, and a dispute thread between the parties and the resolver. Attachments are photos, videos (20 MB) and PDFs (5 MB); a file over its limit is refused before upload.
- Fix 10: a silent tenant gets one 72 hour extension of the key test window; the tenant is asked "Did the keys get handed over?" after arrival and can press Keys received; the agent can attach one optional photo to the arrival, with no location sent; the latest tenancy start is 5 years (1825 days) from today.
- A release build refuses an `http://` API base (a loopback host is allowed only with a local-rehearsal flag).

## What is real and what is not

- Everything runs on a deterministic Sandbox Processor Driver; there is no live Paystack and no real money moves.
- Holding customer funds in production needs a CBN-licensed escrow or trustee partner. This repository is a ledger and approval-gate package, not a deposit holder.
- Text messages are simulated and appear only in the in-app Inbox, so the phone check proves nothing about who owns a number. No real message is sent in any of the three apps.
- Disputes are decided by a person (the resolver or arbiter). The AI only drafts: a summary for the resolver, a quote check, or an order draft. It never approves, pays or decides.
- InputRun's catalog is the "Sample Feed Mill Catalog"; its prices and mills are made up.
- In WaybillSafe the buyer's link opens the approval page; in production approval would sit behind the buyer's own payment authentication. In InputRun, your AI cannot approve, even with the link.

## Known limits

- MaiGida arrival evidence is one optional photo or one optional video, sent with no location (purpose `arrival_video`, separate from `live_video`). Both come from the gallery or file chooser, not the camera, so neither is proven to be live. The app has no video player: the tenant's "Open the video" saves the file.
- MaiGida: use `/app/` with the trailing slash. `/app` without it is not rewritten, because CloudFront sends it to the Lambda origin instead.
- The iOS app has run only in the simulator (signed in against the live API on 2 Dec). The Android build with the `file_picker` dependency (needed for PDFs) has not been checked; only the web build has. No release APK has run on a device or emulator.
- Independent review round 9 (`docs/ui/flutter-web/rebuild/compare-round-9.md`) found no A items. The Inbox and timeline time zone (one hour early) and the old waybill wording in Inbox copy were fixed afterwards (`closing-fixes.md`); old Inbox rows keep their old wording because the text is stored when written. Open B items: the date entry field gives no format hint; the dispute thread screen lacks the MaiGida header; the carrier screen shows a blank area after "The keys are at the flat".
- On a wide window MaiGida uses a top bar plus a bottom dock, not the left rail of the mock. Letting panes are phone screens in a 460 px column, and keyboard tab order does not start at the skip link (`docs/ui/flutter-web/rebuild/post-hackathon-cleanups.md`).
- Two submission tasks were done by Jamal himself, outside the repository: 15.4 (make the repository public) and 15.5 (record the demo video).
