# MaiGida Android debug APK: build and emulator smoke test

Built 2026-11-28 from committed HEAD `76851a1c3b50da5d91ddae9d826cd5c5e2eb6573` in a throwaway worktree (`git worktree add /tmp/mg-apk-wt <sha>`). No source file was edited. `mobile/lib`, `test`, `pubspec` and `public/app` were not touched.

## Deviations and blockers first

1. **Android licences are not all accepted** (`flutter doctor`). The debug build succeeded anyway. A release build was not attempted. Jamal can run `flutter doctor --android-licenses`.
2. **The APK is untracked and not gitignored.** `docs/ui/flutter-web/rebuild/apk/` shows as `??` in `git status`, and the APK is 169 MB. Add the folder to `.gitignore` before any `git add -A`. I did not edit `.gitignore` because it already has uncommitted changes from someone else.
3. **Sign up was not walked.** Only sign in was exercised, with seeded Amina `08030000001`.
4. **My Lettings was still on "Loading your holds..." about 3 s after opening**, in two screenshots. I did not confirm that it ever finishes. My re-check after 10 s produced no screenshot because the file was not written, so I cannot say. This is a possible bug or just a slow first fetch. The Explore list loaded fine.
5. **Explore was only seen as the screen right after sign-in, not reached from the tab bar.** There are four tabs (Lettings, Inbox, Bank, Settings), with no Explore tab and no separate "My lettings" tab. I did not check how Explore is reached from navigation.
6. **Android Back exits the app** from the sign-in screen and from the Bank tab. There is no in-app back handling. Back from Bank went to the launcher, not to Lettings. The session survived relaunch (secure storage works on Android).
7. **The Bank tab has no bottom nav bar**, so a tap meant for Settings at the nav position hit "Save verified bank account". That produced the error "Enter your 11-digit NIN to save this account." The screen is a full-height form, so this is likely by design.
8. **The glass blur cost was not measured.** The emulator uses software rendering (swiftshader, Impeller on OpenGLES). Logcat shows repeated `EGL Error: Success (12288)` lines, which are harmless noise from the emulator. A real phone is needed to judge performance.
9. **Not verified:** the image picker and permission prompts, the camera, and real-device keyboard behaviour. On the emulator, `adb screencap` did not show the soft keyboard, so I cannot report whether it covers the fields. The sign-in layout puts the form at the bottom, with the Sign in button below it.

## Environment

- Doctor (Flutter 3.50.1 stable, Dart 3.14.0). Android SDK at `~/Library/Android/sdk`, platform android-37, build-tools 36.0.0, emulator 35.5.10.0, JDK 21 (Android Studio JBR). Xcode, Chrome and network are OK. The only warning is the unaccepted licences.
- AVD `Pixel_5` (system image android-36 google_apis_playstore arm64). Screen 1080x2340.
- Disk free: 60 GiB before, 54 GiB after. This is above the 15 GB floor throughout.
- Dev server on `127.0.0.1:8210` was already running (PID 30386).

## Base URL

`mobile/lib/core/config/app_config.dart` reads `String.fromEnvironment('MAIGIDA_API_BASE')`. Without it, a non-web build uses `http://127.0.0.1:8000/api/v1`, which is wrong for both the emulator and a real device. No source change is needed, because the value is passed with `--dart-define`. For a real device use `http://<Mac LAN IP>:8210/api/v1`. The server listens on 127.0.0.1 only, so it would also need `--host=0.0.0.0`.

The main `AndroidManifest.xml` has no `usesCleartextTraffic`. The debug build still reached the http server, since the debug manifest allows it. A **release build to `http://` would be blocked** on Android 9+. Release needs HTTPS or a manifest change.

## Commands

```
git worktree add /tmp/mg-apk-wt 76851a1c3b50da5d91ddae9d826cd5c5e2eb6573
cd /tmp/mg-apk-wt/mai-gida/mobile
export PATH=$HOME/fvm/default/bin:$PATH GRADLE_USER_HOME=/tmp/mg-gradle-home
flutter build apk --debug --dart-define=MAIGIDA_API_BASE=http://10.0.2.2:8210/api/v1
~/Library/Android/sdk/emulator/emulator -avd Pixel_5 -no-snapshot -no-audio -gpu swiftshader_indirect
adb install -r maigida-debug-76851a1.apk
adb shell monkey -p ng.maigida.maigida_mobile -c android.intent.category.LAUNCHER 1
```

Build time was 10 min 16 s, mostly the cold Gradle run. Emulator boot took 27 s.

## Artifact

`/Users/captjay98/projects/warden-kobo/docs/ui/flutter-web/rebuild/apk/maigida-debug-76851a1.apk`, 169,113,131 bytes (about 161 MiB).

## Emulator walk (screenshots in `apk/`)

| Screen | File | Result |
|---|---|---|
| Sign in | `01-signin.png` | Renders correctly: brand colours, fonts, pattern. Placeholder `0803 442 1908`. The Face ID row says "Not available in this build yet". |
| Filled sign in | `02-signin-filled-keyboard.png`, `03-signin-before-submit.png` | Typing works, the password is masked. |
| After sign in | `04-explore-lettings.png` | Login against the dev server works (10.0.2.2). Explore Flats lists 19 flats. Naira glyph ₦ renders in bold and mono text. Pending-verification chips look right. |
| Inbox | `05-inbox.png` | 1 unread, dispute and keys notices, dates in mono. Real data from the server. |
| Bank | `05-bank.png`, `05-bank-save-error.png` | Bank chips and NUBAN field, with the NIN error shown after save. |
| My Lettings | `07-my-lettings.png`, `06-relaunch.png` | Stuck on the loading spinner at capture (see item 4). |
| Settings | `08-settings.png` | Tenant Amina, Verified. GTBank locked ····6789, meter bound, toggles, sign out. |

`06-after-back.png` is the launcher after Back from Bank, which shows the Back exit in item 6.

## Cleanup

The emulator was killed. The worktree was removed (`git worktree remove --force`, then `prune`). The build directory and the Gradle home were moved to `~/.Trash` (not deleted). Only the APK folder and this report were written in the main checkout.
