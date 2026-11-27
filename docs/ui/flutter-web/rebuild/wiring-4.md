# Wiring 4: receipt PDF, settings toggles, media uploads, thousands separators

App: `mai-gida/mobile`. Server API: `fix-4-server.md`. Gates run: `flutter analyze` no issues, `flutter test` 147 pass.
Build: one web release build into `mai-gida/public/app` (`--base-href /app/`), served at http://127.0.0.1:8210/app/.

## 1. Receipt PDF (screen 17)
- `lib/core/files/` adds a `FileSaver` (web: Blob plus a temporary link with the real filename `<REF>-receipt.pdf`; other platforms: a stub that returns `false`). It uses the `web` package, added to pubspec.
- The screen checks the bytes start with `%PDF` before saving. It shows "saved" only when the saver returned `true`. On mobile it says saving works only in the web app for now. No share plugin is in pubspec, so nothing else is claimed.

## 2. Settings toggles (screen 20)
- Renewal reminder and haptics read from `/me` and PATCH through `SettingsRepository.updateToggles`. The switch flips at once and goes back if the save fails, with a snackbar naming the error. `meProvider` is invalidated after a save so the screen shows the saved value on return.

## 3. Media uploads (15, 05)
- `lib/core/media/` adds a picker (`image_picker`, already pinned, builds for web and android) and a repository for `POST /media`.
- Evidence photo (15) and utility bill (05) upload through it.
- Live video (05) stays an honest placeholder. No camera-recording or GPS plugin is in the app, and the server takes `capture_source` and GPS as the phone's claim, so sending them would be a fake claim. The screen says this version cannot do it and points to meter or bill.

## 4. Thousands separators
- `lib/core/format/thousands_controller.dart`: a text controller that groups digits as the member types. Used on Post a flat amounts. Explore and Flat detail amounts render grouped (tests in `explore_screens_test.dart`). A grep for other amounts found them already grouped (server display strings or `handover_parts.dart` formatter).

## Not done / not checked
- No browser click-through of the downloaded PDF or a real file upload on the built app; covered by widget tests with fake saver and picker only.
- Android file saving and live video are not built.
