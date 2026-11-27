# MaiGida Flutter: screens 01-05

Authority: `docs/ui/mocks/mai-gida.html`, phones 01 to 05, 390 px. Follows `shared-pieces.md` and `shared-pieces-2.md`. Local only, nothing pushed, no APK.

Checks: `flutter analyze` no issues. `flutter test` 60 passed, whole project (new: OTP autofill, bank strip, initials, Verified row, 2 repository-refusal tests). The refusal test goes red when `_guard` is mutated to `throw e` (seen, then restored).
Web: `flutter build web --no-web-resources-cdn --base-href /app-a/` into `mai-gida/public/app-a` (added `/public/app-a` to `mai-gida/.gitignore`), served at `http://127.0.0.1:8210/app-a/`. Not built into `public/app`.

Pictures (untracked, beside this file): `screens-01-05-mock-NN.png` (mock phone, 390x812), `screens-01-05-app-NN.png` (app at 390x812), `screens-01-05-sbs-NN.png` (mock left, app right). Extra states: `app-04-form.png`, `app-05-form.png`. States are real: 01 and 02 typed with the mock's values; 03 is a member registered through the app (real simulated SMS); 04 and 05 are the landlord `08030000002` after a real save and a real meter bind.

## A bug found and fixed (all five screens)

Every server refusal (wrong password, name mismatch, wrong code, taken phone, meter refused) showed the generic "We could not ... Please try again." The shared Dio interceptor puts the server's message into `DioException.error` as an `ApiFailure`, but the screens catch `ApiFailure` and the repositories never unwrapped it. Fixed once in `DioAuthRepository` and `DioVerificationRepository` (`_guard`, same as the inbox repository). Test: `test/features/auth/repository_error_test.dart`.

## Per screen

### 01 Sign up
Matches: header (peaks, red band, house icon, "MaiGida" / "Your rent reaches the real landlord"), card title, Tenant / Landlord / Agent pill row (ink when chosen), Full name, Nigerian phone, "Continue with SMS code", "I already have an account".
Remaining differences:
- **Password field.** The mock has none. Kept: `POST /auth/register` requires `password` (min 8), and the mock's own screen 02 signs in with a password and offers "Reset password via SMS". Without it a new member could never sign in again. Dropping it would need a backend change (set the password after the SMS code) and a screen the mock does not have.
- The role pills are orientation only: the register payload has no role (the package assigns roles to members through grants and parties).
- Mock inputs are white; app inputs are cream (theme, `lib/app/theme`, not mine).
- Mock CTA is 50 px with a red shadow; the shared dock gives 42 px, flat (`tubali_dock.dart`, core).
- Card gap: mock is 10 px between fields, app 12 (`TubaliTextField` bottom padding, core).
- The mock draws a phone bezel; the app is the bare screen.

### 02 Sign in
Matches: header ("Welcome Back" / "Sign in with your phone", house icon), phone and password fields, "Sign in to MaiGida", "Reset password via SMS".
Remaining differences:
- **Biometric strip copy.** Mock: "Face ID / Biometric unlock ready / Required before approving rent or bank changes." The app has no biometric plugin (no `local_auth`), so "ready" would be false. It reads "Face ID / Biometric unlock / Not available in this build yet. Sign in with your password.", brass dot instead of green. Becomes the mock's copy when `local_auth` is wired.
- "Reset password via SMS" shows a snackbar only. There is no reset endpoint in `/api/v1`, so no code is sent. (Not changed by me; it was already so.)
- Same input colour, CTA height, field gap as 01.

### 03 Verify number
Matches: header (chat icon, "Verify Number", phone as "0803 442 1908", "Step 2" pill), card title, six wells (50 px, radius 12, 2 px line, mono 22, Tubali red once filled, "·" empty), brass strip "In-app SMS: 210848 / Simulated SMS · no carrier charge.", "Auto-fill 210848", "Confirm number".
Changes made: the second "SMS code" text box is gone (a transparent field over the wells takes the typing); the code and the Auto-fill button are real, read from the member's own inbox (`GET /inbox`, newest `otp` notice) because `SimulatedSmsGateway` writes the code there.
Remaining differences:
- Reading the inbox marks that notice read. With a real SMS provider the inbox holds no `otp` notice, the strip then says "Simulated SMS / No carrier charge. The code is in your in-app inbox." and no button shows.
- Empty well "·" renders heavier than the mock's.
- Not screenshotted: the wells filled, and the wrong-code refusal (covered by widget tests: autofill fills the six wells, a wrong code shows the server message).

### 04 Payout bank
Matches: header (bank icon, "Payout Bank", "Rent & refund destination"), bank pills in the mock's red `.pill-btn--tubali` with the mock's short labels, 10-digit NUBAN, person strip (green initials circle, bold name, mono "Access Bank · ••••••8821", "Matched" chip), save button.
Remaining differences:
- **NIN and account name fields** (mock has only the NUBAN). `POST /verifications/bank` requires `nin` (11 digits) and `account_name`; there is no endpoint that resolves a NUBAN to a name, so the app cannot show "Matched" before the member types both. Needs a backend resolve step to remove them.
- **Order of states.** Mock shows the strip before saving, with the button "Save verified bank account". The app shows the strip after Save (that is when the API matches), and the button then reads "Continue to property proof".
- **Two more banks.** The mock shows 4 (Access, GTBank, Zenith, Kuda). The sandbox supports 6, so UBA and FirstBank sit on a second row.
- **Masked number.** Mock shows the full "0041928821"; the API returns only `••••••8821` (R7.4, never a full NUBAN back), so the app shows that.
- **Name.** Mock "Alhaji Musa Bello / MB"; the sandbox resolves Access to "Chinedu Eze / CE". Data, not layout.
- Tab bar hidden on this screen, as in the mock.

### 05 Verify flat
Matches: header (bolt icon, "Verify Flat", "KAEDCO" pill), discos in `.pill-btn` row, meter field, result strip "Meter matched · address / Registered to ...", "NIN + Bank Name Match" row with a Verified chip, helper line under the button.
Changes made: result strip and the Verified row added; the fingerprint line was removed (the mock has none and it is derived from the meter); the helper text now sits under the button as in the mock (local `_ProofDock`, because the shared dock puts it above).
Remaining differences:
- **Three-path selector (MG-R4.2).** The mock draws only the meter path. The spec requires meter, utility bill and live video, so "Use a utility bill instead" and "Use a live video instead" sit below the card as quiet pills. Bill and live video forms are unchanged and have no mock.
- **4 discos** (KAEDCO, AEDC, IKEDC, EKEDC) in one row; the mock shows 3.
- **"0 active lettings on this meter"** is left out: the API returns no count. The strip reads "Registered to Aisha Bello." (sandbox fixture for that meter) instead of "Alhaji Musa Bello · 0 active lettings on this meter."; address is "12 Barnawa GRA, Kaduna" not "Barnawa GRA, Flat 2B".
- **"NIN + Bank Name Match"** reads `GET /me` (`payout_label` set only after a matched bank save). It shows "Not done" (red chip) when the bank step has not run; the mock shows only the Verified state.
- **Order of states.** Mock shows the result with the button "Bind meter to this flat"; the app shows the result after binding, and the button then reads "Continue to Explore".
- Meter field is IBM Plex Mono only for numeric keyboards; the meter field uses the text keyboard, so the value is in the body sans (mock: mono). Not changed.

## Files

`lib/features/auth/presentation/{sign_up,sign_in,verify_otp}_screen.dart`, `lib/features/auth/data/auth_repository.dart`, `lib/features/auth/providers/otp_sms_provider.dart` (new), `lib/features/verification/presentation/{bank_kyc,property_proof}_screen.dart`, `.../widgets/proof_parts.dart` (new: person strip, chip, kv row), `.../data/verification_repository.dart` (`bankMatched`), `.../providers/verification_providers.dart`, tests `test/features/auth/*`, `test/features/verification/*`, `test/support/fakes.dart` (one method on the fake), `mai-gida/.gitignore`.
Not touched: `lib/core/*`, `lib/app/*`, shell, screens 06-08 and 18-20.

## Not checked

- Wrong-code and refusal states on screen (covered by widget tests only).
- Bill and live-video forms on screen.
- 360 px; the Playwright matrix was not re-run.
- Mutation proof only for the repository guard, not for the new screen code.
