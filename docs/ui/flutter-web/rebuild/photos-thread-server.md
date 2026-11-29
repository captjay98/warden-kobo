# Listing photos and the dispute thread: server

Server only (`mai-gida`). Full Pest suite: 281 passed (4151 assertions), 13 of them new in `tests/Feature/PhotosAndThreadTest.php`. No mobile file and no package file was touched. Routes are under `/api/v1`, Bearer auth, standard envelope `{ok, data, meta}`; refusals are `{ok:false, error:{code, message, fields}}` (422 validation, 404 not found, 429 rate limit).

## Deviations from the brief (read first)

1. **Tests were written after the code, not before.** Instead of red-first, the guard tests were proven by mutation: with the re-encode removed the EXIF test fails, with the limiter relaxed the rate-limit test fails, with the "only while disputed" check removed the disputed test fails; each file was restored byte for byte (`cmp`).
2. **`photos` changed shape.** `GET /listings` and `/listings/{id}` used to return `photos` as the free-text strings of `photos_json`. They now return `[{id, url, w, h}]` built from uploads. `photos_json` is still accepted by `POST /listings` and stored, but is no longer returned. No existing test asserted on it. `photo_count` is new.
3. **"The existing audit" is a new table.** The only audit table that exists is `mcp_calls`, which is for MCP calls and written by the package. The thread has its own append-only app table `dispute_thread_audit` (ids and counts only, passed through the package `Redactor`).
4. **Attach is POST, plus PUT/DELETE.** No PATCH. `POST /listings/{id}/photos` appends. `PUT /listings/{id}/photos/order` reorders. `DELETE /listings/{id}/photos/{photoId}` removes.
5. **No-library fallback is stricter than asked.** With neither Imagick nor GD, any image carrying an EXIF block is refused (not only those with a GPS tag). This host has both, so the normal path re-encodes. The fallback is switchable with `MAIGIDA_IMAGE_DRIVER=none` and is tested.
6. **Quota counts listing photos only** (25 MB per member, all their `listing_photo` uploads, attached or not). Evidence videos and dispute attachments are bounded by their own per-file and per-letting limits instead; a 25 MB total would block a single 20 MB video.
7. **A resolver can read the thread only while the letting is disputed** (the existing `isResolver` rule). Parties can read it after the dispute ends and cannot post.
8. **The thread does not scan for codes**, as instructed. Every thread response carries `meta.notice` ("Never share a release or reject code in this thread. MaiGida will never ask for one."). The client should show it above the composer.
9. Signed attachment links carry `for=<member id>` (signed), so the server can audit who opened a file. They are bearer links for 10 minutes: anyone who gets the URL can open the file until it expires.
10. The data volume was under 2 GB free for part of the work; the full suite ran after it recovered (23 GB free).

## Config keys (`config/mai-gida.php`, `media`)

| key | env | default |
|---|---|---|
| `media.listing_photo.max_bytes` | `MAIGIDA_PHOTO_MAX_BYTES` | 1 572 864 (1.5 MB, per photo, on upload) |
| `media.listing_photo.max_per_listing` | `MAIGIDA_PHOTO_MAX_PER_LISTING` | 8 |
| `media.listing_photo.quota_bytes` | `MAIGIDA_PHOTO_QUOTA_BYTES` | 26 214 400 (25 MB per member) |
| `media.listing_photo.max_pixels` | `MAIGIDA_PHOTO_MAX_PIXELS` | 24 000 000 |
| `media.listing_photo.image_driver` | `MAIGIDA_IMAGE_DRIVER` | `auto` (imagick, then gd, else `none`) |
| `media.dispute_attachment.max_bytes` | none | photo 8 MB, video 20 MB, pdf 5 MB |
| `media.dispute_attachment.max_per_letting` | `MAIGIDA_THREAD_MAX_ATTACHMENTS` | 10 |
| `media.dispute_attachment.max_per_message` | none | 5 |
| `media.dispute_attachment.posts_per_minute` | `MAIGIDA_THREAD_POSTS_PER_MINUTE` | 20 per member |
| `media.signed_url_minutes` | `MAIGIDA_SIGNED_URL_MINUTES` | 10 |
| `media.disk` | `MAIGIDA_MEDIA_DISK` | `local` (private, `storage/app/private`) |

## 1. Listing photos

### Upload: `POST /media` (multipart), `purpose=listing_photo`

Fields: `purpose`, `file`. JPEG, PNG or WebP only, decided from the file's bytes (a text file named `.jpg` is refused; a PNG named `.txt` is accepted as a PNG). Over 1.5 MB, over 24 MP, unreadable, or EXIF with no library: 422 on `file`. The server re-encodes (autorotates, then strips EXIF, GPS and every other tag; JPEG at quality 85) and stores the result under a random name `media/listing_photo/<member id>/<40 random chars>.<ext>`.

```json
{"ok":true,"data":{"key":"media/listing_photo/12/Qx...40 chars.jpg","purpose":"listing_photo","kind":"photo","mime":"image/jpeg","size_bytes":183422,"width":1600,"height":1200},"meta":{"workspace":"sandbox"}}
```

A refusal for quota: `422 {"error":{"code":"VALIDATION_ERROR","fields":{"file":["Your photo storage is full (25 MB). Remove a photo you no longer need, then try again."]}}}`.

### Attach: `POST /listings/{id}/photos` (owner only, 404 for anyone else)

```json
{"photos":[{"key":"media/listing_photo/12/....jpg"},{"key":"media/listing_photo/12/....jpg"}]}
```

Appends after the current photos, in the order sent. First photo of the listing is the cover. At most 8 per listing in total (the 9th gives 422 on `photos`). A key must be your own, a `listing_photo`, and unused (422 on `photos.N.key`). Returns `201`:

```json
{"ok":true,"data":{"photo_count":2,"photos":[{"id":41,"url":"https://host/api/v1/media/41?expires=1764366000&signature=...","w":1600,"h":1200},{"id":42,"url":"...","w":900,"h":1200}]}}
```

### Reorder: `PUT /listings/{id}/photos/order`

`{"order":[42,41]}` must list every photo id of the listing exactly once (else 422 on `order`). Returns the same `{photo_count, photos}`.

### Remove: `DELETE /listings/{id}/photos/{photoId}`

Deletes the row and the file (this frees quota), closes the gap, so the next photo becomes the cover. Returns `{photo_count, photos}`.

### Reading

`GET /listings` and `GET /listings/{id}` (public, no sign-in) now carry on every card:

```json
{"photo_count":2,"photos":[{"id":41,"url":"<signed url>","w":1600,"h":1200}]}
```

Anyone who can see the listing sees its photos. The `url` is a signed link valid 10 minutes; it holds no storage path. `GET <url>` needs no Bearer header (the signature is the authority), answers `200` with the image, `Content-Type`, `X-Content-Type-Options: nosniff`, and `403` once expired or altered. Do not cache the url past 10 minutes: re-read the listing.

## 2. Dispute thread

Tables (app-owned): `disputes_messages(letting_id, author_user_id, author_role, body, created_at)`, `message_attachments(message_id, media_upload_id, media_key, kind, name, size_bytes)`, `dispute_thread_audit`. Migration `2026_11_29_100000_listing_photos_and_dispute_thread.php` (also adds `listing_id, position, width, height, original_name` to `media_uploads`).

### Upload: `POST /media`, `purpose=dispute_attachment`

Photo (JPEG, PNG, WebP, HEIC) up to 8 MB, video (mp4, mov, webm) up to 20 MB, PDF up to 5 MB, by bytes. Photos here are stored as sent (no re-encode). The display name is cleaned (no path, no markup, 100 chars).

```json
{"ok":true,"data":{"key":"media/dispute_attachment/12/....pdf","purpose":"dispute_attachment","kind":"document","mime":"application/pdf","size_bytes":90210,"name":"lease.pdf"}}
```

(`kind` here is `photo`, `video` or `document`; the thread shows `document` as `pdf`.)

### Read: `GET /lettings/{ref}/dispute/messages?page=1&per_page=30`

Parties always; the granted resolver while the letting is disputed; anyone else gets 404. Oldest first, `per_page` 1 to 100 (default 30).

```json
{"ok":true,"data":{
  "messages":[{"id":7,"author_name":"Tenant Aisha","author_role":"tenant","mine":true,"body":"The keys do not open the gate.","at":"2026-11-29T10:02:11+01:00",
    "attachments":[{"id":3,"kind":"photo","name":"door.jpg","size_bytes":183422,"url":"<signed url, 10 min, for this reader>"}]},
   {"id":8,"author_name":"MaiGida Dispute Resolver","author_role":"resolver","mine":false,"body":"Please send a photo of the lock.","at":"...","attachments":[]}],
  "page":{"page":1,"per_page":30,"has_more":false,"total":2}},
 "meta":{"workspace":"sandbox","notice":"Never share a release or reject code in this thread. MaiGida will never ask for one."}}
```

`author_role` is `tenant`, `landlord`, `agent` or `resolver`. The resolver is never named. `body` is plain text: render it as text, never as HTML or Markdown, and do not auto-link it.

### Write: `POST /lettings/{ref}/dispute/messages` (throttled 20 per minute per member, 429 after)

```json
{"body":"The keys do not open the gate.","attachments":["media/dispute_attachment/12/....jpg"]}
```

`body` up to 2000 characters, HTML tags stripped, control characters removed, may be empty when there is an attachment. `attachments` up to 5 keys per message, 10 files per letting in total. Each key must be your own unused `dispute_attachment` upload (422 on `attachments.N` otherwise). Only while the letting is disputed, else `422 STATE_RULE_VIOLATION` with `error.fields.reason = "not_disputed"`. Returns `201 {data:{message:{...as above...}}, meta:{notice}}`. A message never changes the deal, moves money or settles anything; it is rejected nowhere on the strength of its words (no code scan).

### Notice and audit

A post writes an inbox row, `kind: "dispute"`, to the other parties and to the granted resolver (never to the author): "There is a new message on the dispute for Barnawa GRA. Open the letting to read it. Simulated SMS: no real message is sent." It has no message text and no file name. Title in the inbox: `Dispute update`.

Audit rows (`dispute_thread_audit`): `message_posted` (character count, file count), `thread_read` (count, page), `attachment_read` (kind; written when a signed attachment link is opened, with the member the link was issued to). Never body text, key, signature or code.

## 3. Timeline

`GET /lettings/{ref}` `timeline` gains one row per posted message, no text:

```json
{"at":"2026-11-29T10:02:11+01:00","actor_name":"Tenant Aisha","actor_role":"tenant","event_key":"dispute_message","label":"Message posted in the dispute, with 1 file"}
```

Without files the label is `Message posted in the dispute`. A resolver's row shows `MaiGida Dispute Resolver`.

## What the Flutter client needs

1. Upload flow for a listing: shrink first (long edge at most 1600 px, JPEG about 400 KB, quality 80 to 85; the server refuses over 1.5 MB), `POST /media` with `purpose=listing_photo`, collect the keys, then `POST /listings/{id}/photos` once with all keys in order. A failed attach leaves the uploads unused and re-attachable; unattached uploads still count toward the 25 MB quota until the app attaches or the member removes them (there is no delete for an unattached upload yet).
2. Dispute attachments: `purpose=dispute_attachment`. Compress photos the same way (the 8 MB cap is generous). Videos up to 20 MB, so record at low quality (about 720p). A message is one `POST` with the keys.
3. Do not store signed urls. Load images straight from `url` (no auth header) and re-read the list on expiry (403) or when a screen reopens.
4. Show `meta.notice` above the composer. Render `body` as plain text.
5. Poll `GET /lettings/{ref}/dispute/messages` (no push exists); the inbox notice with `kind: "dispute"` is the signal to refresh.
6. On 429 show "slow down" and keep the draft.

## Storage disk risk

- Files are on the private `local` disk (`storage/app/private`) by default, which is the laptop disk. 25 MB per member for photos, up to 10 attachments of up to 20 MB per disputed letting (200 MB worst case per letting). On a nearly full machine these writes fail with a 500; production needs `MAIGIDA_MEDIA_DISK` on S3 (the code uses the Storage facade throughout) and a retention rule.
- A deleted listing photo is removed from disk. Dispute attachments are never deleted by the server.
- No virus scan and no video length check (unchanged from fix 4). Dispute photos keep their EXIF, because they are evidence between two parties and are served only to them.
- PHP's own `upload_max_filesize` and `post_max_size` apply before Laravel. The CLI on this machine reports 512M for both, so `php artisan serve` takes a 20 MB video; a deployed FPM or Lambda host must set both above 20 MB.
- Orphan uploads (never attached) are not cleaned up. A nightly prune of uploads older than a day with `attached_at` null is the next step.
