# Live video with place (screen 05, option C)

Code commit `6fae02a` in warden-kobo (local, unpushed). Debug APK built from a clean worktree at that SHA.

## Deviations and unverified first

1. **The web build makes no live claim at all.** The brief asked for a web path that sets `capture_source` to what was really used. The server accepts only `capture_source=live_camera` (`MediaUploadRequest`, `PropertyVerificationService::verifyLiveVideo` refuses anything else), and a browser file chooser cannot show that a file came from a live camera. So on web the path shows "A live video has to be recorded in the MaiGida phone app…" and sends nothing. `DeviceLiveCapture.supported` is `!kIsWeb`. Not exercised in a browser; covered by a unit test and a widget test with a fake. `public/app` was not rebuilt (see 8).
2. **Camera-denied path not proven on the emulator.** I tapped Deny on the camera prompt and the system camera opened anyway, so I cannot say what the denied branch does on a device. It is covered only by the fake-recorder widget test (`cameraDenied`). The place-denied path was proven on the emulator (screenshot 12).
3. **"GPS unavailable" not tried on the emulator.** Only the fake test covers it. The server requires `lat` and `lng` for a live video (both at upload and verify), so the screen says the place is needed and lets the member continue only by using another proof.
4. **The 30 s limit is a request to the camera app** (`pickVideo(maxDuration: 30 s)`). Nothing measures the clip afterwards, and the server has no length check either (comment in `MediaStore`). The emulator clip was about 4 s.
5. **iOS not built or run.** Info.plist strings added and `plutil -lint` passes. Nothing else checked.
6. **geolocator is 14.0.2, not the newest 14.1.2.** 14.1.x needs a newer `flutter_secure_storage` than the app's 9.x, and pub refused the solve. Pinned exactly. Chosen over `location` because it is the widely used maintained plugin with `openAppSettings`. I also pinned `image_picker` exactly (`1.2.4`, the lock's version). Other dependencies in `pubspec.yaml` still use `^` ranges (not mine to change).
7. **The sent-clip line shows the camera app's raw file name** (a long UUID `.mp4`). Works, looks bad. Not fixed.
8. **The empty-address refusal is vague.** Submitting with an empty LGA or street shows "The request was refused." The same happens on the bill path. I hit it on the emulator. Not changed.
9. **`public/app` was left alone.** `docs/ui/flutter-web/rebuild/compare-round-7.md` is not committed (`git log` on it is empty), so I did not rebuild.
10. **Disk is low now: 9.5 GiB free**, under the 15 GB floor (it was 37 GiB when I started the build). I did not delete anything. The Gradle home is in `~/.Trash` (`gradle-lv-*`). Emptying the Trash is yours. Another process may also be using space.
11. `docs/ui/flutter-web/rebuild/apk/` is untracked and not ignored. `.gitignore` already has someone else's uncommitted edit, so I did not touch it. Add `docs/ui/flutter-web/rebuild/apk/` to it before any `git add -A` (the APK is about 170 MB).
12. Main checkout is now on branch `build` with another commit (`94b5eb0`) on top of mine. `6fae02a` is intact in it.

## What was built

- `lib/core/media/live_capture.dart`: `LiveCapture` (screen dependency) and `DeviceLiveCapture`, which composes `VideoRecorder` (image_picker `pickVideo`, camera source) and `LocationReader` (geolocator). Order: place permission, record, read the place when recording ends. A refused place never opens the camera.
- `MediaRepository.upload` takes `onProgress` (Dio `onSendProgress`).
- `property_proof_screen.dart`, live path: one plain sentence (the tenant and the resolver can see the video and where it was recorded), a caption saying the camera and place are the phone's claim and not proof, Record button, progress bar, "Try sending the video again" (keeps the recorded file, does not record again), "Open phone settings" for denied camera or place, "Recording cancelled. Nothing was sent.", and the shared address fields. Verify stays disabled until the upload has a key. The other proof tabs are never blocked. The word "verified" is not used for the camera or place.
- Upload sends `purpose=live_video`, `capture_source=live_camera`, `lat`, `lng`. The proof call repeats the same three values, as the server requires.
- Android manifest: CAMERA, ACCESS_FINE_LOCATION, ACCESS_COARSE_LOCATION, camera and GPS `uses-feature required=false`. No background location, no RECORD_AUDIO (the camera app records sound). iOS Info.plist: `NSCameraUsageDescription`, `NSMicrophoneUsageDescription`, `NSLocationWhenInUseUsageDescription`.

## Tests

`flutter test`: 237 pass. New: `test/core/live_capture_test.dart` (5), `test/features/verification/live_video_test.dart` (9: explanation, success with exact fields on upload and proof, submit disabled, camera denied, place denied, no fix, cancelled, upload fail then retry without re-recording, web). The old "live path unavailable" test was removed.

Mutation checks (original copied in a separate step first, file restored and re-run green after): upload source `'camera'` (caught), lat/lng swapped in the proof call (caught), `supported => true` on web (caught), skipping the place permission check (caught), submit enabled without an uploaded key (caught).

`flutter analyze`: one warning, a duplicate import in `test/features/checkout/nip_transfer_test.dart`, not touched by me.

## Emulator run (Pixel_5, android-36, built from the clean worktree at 6fae02a, `MAIGIDA_API_BASE=http://10.0.2.2:8212/api/v1`)

Server: `artisan serve` on 127.0.0.1:8212, `CACHE_STORE=file`, own database `wk_live_video_8212` (created, migrated, seeded, `warden:live`, members created with `warden:member`). Stopped afterwards. :8210 untouched. The emulator's virtual camera (`hw.camera.back = virtualscene`) did produce frames this time. Location from `adb emu geo fix 7.4165 10.5105`.

What worked (screenshots in `docs/ui/flutter-web/rebuild/apk/live-video/`):

| Step | File | Result |
|---|---|---|
| Sign in | `02b-filled.png`, `04-signed-in.png` | Works. First debug launch took 34 s. |
| Bank match (Aisha Bello, sandbox) | `07-bank-aisha.png`, `09-proof-meter.png` | Matched, continue to proof. |
| Live video tab | `10-live-tab.png` | Explanation and button render. |
| Place permission prompt | `11-permission.png` | Real Android prompt. |
| Place denied | `12-location-denied.png` | Red text, "Open phone settings", other proofs named. |
| Allow, then camera prompt | `13-after-allow.png` | Real prompt for camera. |
| Recording | system camera showed the virtual scene | A clip of about 650 KB came back. |
| Upload and place | `15-recording.png` | "…mp4 sent · place 10.5105, 7.4165". |
| Verify with an empty address | `16-review.png` | "The request was refused." (item 8). |
| Verify with address filled | `18-result.png` | Button turned to "Continue to Explore". |

Server rows after the run: `media_uploads` live_video, mime video/mp4, 647,357 bytes, claimed_capture_source `live_camera`, claimed lat 10.5105 / lng 7.4165, attached; `property_verifications` proof_type `live_video`, capture_source `live_camera`, gps 10.5105 / 7.4165.

What did not work or was not tried: camera-denied branch (item 2), GPS off (item 3), upload retry on a bad network (widget test only), a clip over 30 s, a real phone. My adb tap that was meant to stop the recording hit the Verify button instead (the camera had already returned), which is why 16 shows the refusal. Screenshot `01-launch.png` is the sign-in screen; the first launch frames were blank white while the debug build started.

Cleanup: emulator killed, :8212 server stopped, worktree removed and pruned, Gradle home moved to the Trash. The worktree `build/` directory went with `git worktree remove --force`. The test database `wk_live_video_8212` and its test members (08030000099, 08030000098) remain. The APK is at `docs/ui/flutter-web/rebuild/apk/maigida-debug-6fae02a.apk` (uncommitted).

## Side margins: phones under 600 dp fill the width (commit `f2482c2`)

Cause as briefed: `app.dart` wrapped every screen in `Center` + `ConstrainedBox(maxWidth: 390)` on a `plasterDeep` ground. Now an `AppFrame` widget: below 600 dp logical width the plaster-dots ground fills the screen (no gutters, no constrained box); at 600 dp and above the centred 390 column is unchanged (shortcut comment: no desktop layout yet).

**Not checked first:** pixel capture used the web build in Chromium at 1x. No phone or emulator at 412 or 430 dp. The signed-in member has no lettings, no inbox notices and a short Explore list (3 external flats), so list rows with long text, the glass sheets (pickers, links sheet), the deed, the handover and dispute screens were not seen at 412 or 430. `public/app` was not rebuilt (`compare-round-7.md` is still not committed). Captures came from two throwaway web builds (`--base-href /before/` at `3d7f7b7`, `/after/` at `f2482c2`) served on :8213 with the API proxied to :8212 (both stopped, worktrees removed).

Tests: `test/core/app_frame_test.dart`, widths 360, 390, 412, 430 (content equals the full width) and 600, 800 (content 390), set with `tester.view.physicalSize`. Mutation (`< phoneBreakpoint` changed to `< 0`) failed the 412 and 430 tests; restored. Full `flutter test`: 242 pass. `flutter analyze lib`: clean.

**390 unchanged:** nine screens captured before and after at 390 (sign-in, Explore, My lettings, Inbox, Bank, Property proof, Check quote, Post a flat, Settings). All nine PNG pairs are byte-identical (`cmp`).

**At 412 and 430 (after), what looks wrong:** nothing clearly broken on those nine screens. Header band and its teeth, the glass nav B, the docks, the chip rows (Kaduna/Abuja/Lagos wrap as before), the cards, the bank and quote forms and the two-column Post a flat fields all stretch to the width with the same 16 px side padding, no overflow or clipped text. Nothing was changed beyond the frame. Captures are in `docs/ui/flutter-web/rebuild/frame-fix/` (`<before|after>-<width>-<n>-<screen>.png`, untracked) with `capture.mjs`.
