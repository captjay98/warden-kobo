# Fix 4 server: what the Flutter side can call now

Server only (`mai-gida`, Laravel). All routes are under `/api/v1`, Bearer auth, standard envelope `{ok, data, meta}`. Validation failures are HTTP 422 with Laravel's `errors` object. Pest: 129 passed (was 122).

## 1. Year-2 renewal reminder (delivery)

- No new endpoint. When a letting is receipted a `renewal_reminders` row is stored (already so). It now reaches the tenant's in-app inbox as a message with `kind: "renewal"`, title `Renew <place> directly`, body e.g. `Your tenancy at Barnawa GRA ends on 2027-12-31. Renew directly at the same rent, ₦1,200,000, with no agent fee.`
- Sent when the workspace-clock date is on or after `remind_on_date` (30 days before the tenancy ends), by: the daily command `php artisan maigida:renewal-reminders` (scheduled 08:00) and by sweep-on-read when the tenant calls `GET /inbox`. It is sent once (`renewal_reminders.status` goes `scheduled` to `sent` under a row lock).
- Skipped while the member's `renewal_reminder` setting is off. It stays `scheduled` and goes out when they turn it back on.
- Honesty: the SMS is simulated. It is an inbox row, nothing is sent to a phone. The text holds no code, token or link.
- Flutter: nothing to build except showing `kind == "renewal"` in the inbox list (title is already in the `title` field).

## 2. Settings toggles

`PATCH /settings` now also accepts (each optional, JSON boolean; non-boolean gives 422):

```json
{ "renewal_reminder": false, "haptics": true }
```

Response: `data.updated` (list of changed field names) and `data.user`. `GET /me` and every `user` object now carry:

```json
"settings": { "renewal_reminder": true, "haptics": true }
```

Defaults are both `true` for a member who never saved. A name-only save leaves the toggles alone. Haptics is stored server-side for the member; the phone still has to act on it.

## 3. Media uploads (evidence photo, utility bill, live video)

Before: the API accepted any free-text `media_key` string, nothing was uploaded. Now a key must come from an upload.

### Upload: `POST /media` (multipart/form-data, throttled 30/min)

| field | when | notes |
|---|---|---|
| `purpose` | always | `dispute_evidence`, `utility_bill` or `live_video` |
| `file` | always | see limits below |
| `capture_source` | `live_video` only | must be `live_camera`; prohibited for other purposes |
| `lat`, `lng` | `live_video` only | numbers, -90..90 and -180..180; prohibited for other purposes |

Limits (mime is sniffed from the file bytes, not the filename):

| purpose | types | max |
|---|---|---|
| `dispute_evidence` | jpeg, png, webp, heic, mp4, mov, webm | 50 MB (photos share the cap) |
| `utility_bill` | jpeg, png, webp, heic, pdf | 8 MB |
| `live_video` | mp4, mov, webm | 50 MB |

Response `201`:

```json
{"ok":true,"data":{"key":"media/dispute_evidence/12/<40 random chars>.jpg","purpose":"dispute_evidence","kind":"photo","mime":"image/jpeg","size_bytes":123456}}
```

For `live_video` the data also has `"claimed": {"capture_source":"live_camera","lat":10.5222,"lng":7.4383}`. `kind` is `photo`, `video` or `document`.

Dart (dio): `FormData.fromMap({'purpose': 'utility_bill', 'file': await MultipartFile.fromFile(path)})`, posted without a manual content-type header.

### Attach

The upload `key` goes in the existing calls. Each key is checked: it must be the caller's own upload, for that purpose, and not used before. Otherwise 422 with the error on the field (`media_key`, or `evidence.N.key`).

- `POST /verifications/property/bill`: `media_key` is the `utility_bill` upload key. Other fields unchanged (`state`, `lga`, `street_address`, `unit_label?`, `meta.bill_date`, `meta.owner_name`).
- `POST /verifications/property/live-video`: `media_key` is the `live_video` key. `capture_source` (`live_camera`), `lat` and `lng` must repeat exactly what was sent with the upload (tolerance 0.000001), else 422. The response now has `capture_basis: "client_claim"`.
- `POST /lettings/{ref}/disputes`: `evidence: [{"type":"photo","key":"<key>"}]`. `type` must equal the upload's `kind` (`photo` or `video`). Max 10 items as before.

### What the server does not know

- `live_camera` and the GPS are the phone's claim. The server cannot see the camera. It records them as `claimed_*`, still refuses a claim outside the city bounds, and labels the result `client_claim`. A gallery video from a modified client would pass. Real proof needs a platform attestation, not built.
- No video length check (no ffprobe on the host) and no virus scan.
- The bill date and owner still come from `meta` sent by the client (the sandbox `MetadataBillExtractor`); the upload is not read.
- There is no endpoint to view an uploaded file, so a resolver cannot open evidence yet. Not asked for here; needs a party-or-resolver download route.
- Files go on disk `MAIGIDA_MEDIA_DISK` (default `local`, private). Package unchanged.

Behaviour change to know: old clients that send a made-up `media_key` or evidence key now get 422.

## 4. Receipt PDF

`GET /lettings/{ref}/receipt.pdf` was already correct; checked and pinned with a test. It returns `200`, `Content-Type: application/pdf`, `Content-Disposition: attachment; filename="<ref>-receipt.pdf"`, `Cache-Control: private, no-store`. The body starts `%PDF-1.4`, ends `%%EOF`, has a valid xref table, the stamp (`MAIGIDA`, `PAID IN FULL` or `SETTLED BY RESOLVER`, date) and the Naira amounts. A non-party gets 404. The bug is on the Flutter side: it must write `response.data` (bytes, `responseType: ResponseType.bytes`) to a file or hand it to a share/open plugin, and it must send the Bearer header.

## Also fixed

`PropertyAddress::__toString()` threw a 500 when `unit_label` was omitted (a field the API marks optional); bill and live-video calls without a unit now work.

## Tests

`tests/Feature/Fix4SettingsAndMediaTest.php` (settings, upload limits, ownership, bill and live-video attach) and three new tests in `tests/Feature/HandoverAndDisputeTest.php` (reminder timing, once only, toggle, command and inbox read; PDF structure). Red first. Two existing tests now attach real uploads through `mediaKeyFor()` in `tests/Pest.php`.
