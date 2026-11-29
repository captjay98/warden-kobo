# Post-hackathon cleanups

Known gaps, cut from the hackathon scope on purpose. Each says what is wrong today, who it affects, why it was cut, and what a fix takes.

## 1. Letting panes are phone screens in a 460 px column

- **Wrong today:** the lock, pay, keypad, codes and receipt panes are the phone screens placed in a 460 px column on the wide layout. There is an empty gap beside them, a repeated title banner, and no match to the web mock frames.
- **Affects:** anyone using the app at 600 px and wider (desktop, tablet). Phones are not affected.
- **Why cut:** Jamal cut it (29 Nov) to protect the submission; the panes work, they only look unfinished.
- **Fix:** rebuild about six screens as desktop cards and compare each one to its mock frame. Roughly one to two days including the compare round.

## 2. Keyboard tab order

- **Wrong today:** Tab starts at the first card, not at the skip link, and the dock is not reached within 24 stops.
- **Affects:** keyboard-only and screen-reader users. Mouse, touch and the `/` command bar work.
- **Why cut:** Flutter web builds the DOM order itself. The focus-order attempt (traversal groups) had no effect on it.
- **Fix:** needs an experiment per Flutter version: a custom `FocusTraversalPolicy` checked against the real DOM order, or moving the skip link and dock earlier in the widget tree. Unknown effort, test with a real screen reader.

## 3. iOS is not built

- **Wrong today:** only Android and web are built and run. `ios/` has not been compiled or run on a device or simulator.
- **Affects:** every iPhone user.
- **Why cut:** no iOS build was in scope and nothing was installed for it.
- **Fix:** build on a Mac with Xcode, set the bundle id and signing team, test the camera and photo permission strings. Half a day if nothing breaks.

## 4. Real signing key and HTTPS host

- **Wrong today:** release builds need an upload keystore and an HTTPS API base that only the owner can provide. Only a local test keystore under `.tmp` exists. The sandbox runs on `http://127.0.0.1:8210`.
- **Affects:** anyone who would install a release APK; a public review.
- **Why cut:** the real key password and a paid host are Jamal's decisions. They must not be created or stored by an agent.
- **Fix:** Jamal runs the keytool command in `mai-gida/mobile/tool/make-upload-keystore.md`, fills `android/key.properties` (gitignored), and picks a host.

## 5. Flutter web text selection

- **Wrong today:** the web build draws to a canvas, so text on most screens cannot be selected or copied, and browser find-in-page does not see it.
- **Affects:** web users who want to copy a reference, an account number or an address.
- **Why cut:** a platform trait of the Flutter web renderer, not a bug in one screen.
- **Fix:** wrap the copy-worthy values in `SelectableText`, one screen at a time (account numbers, references, codes). A day for the main ones.

## 6. Other known gaps

- Orphan uploads (never attached listing photos) are not cleaned up on the server and count toward the 25 MB per member quota.
- Photos are shrunk to 1600 px at quality 80 by the platform picker; the app cannot aim for a byte size such as 400 KB. It refuses a photo over the server's 1.5 MB before uploading.
- Listing photos can be reordered and removed only before the flat is posted; after posting there is no screen for `PUT /listings/{id}/photos/order` or `DELETE .../photos/{id}`.
