# Fix 7 (Flutter): caretaker no-fee, lister wording, invite kind, open counts, one refund line, unit row

Flutter only (`mai-gida/mobile`). No server, no package change. Local commit `5ec9cf6`, unpushed. `flutter test`: 224 pass (210 before, 14 new or changed), `flutter analyze lib`: clean. Kiro has not verified these claims.

## Deviations and unverified (read first)

1. **Landlord is picked by name, not by phone.** New letting only has the landlord's phone, and `carrier_links` only has landlord names (server sends no id or phone). Rule used: no links = agent; links of one kind only = that kind; **both kinds = a "which landlord" chip row (the landlord names from the links) appears and sending is refused ("Pick the landlord you are acting for.") until one is picked**. Picking again re-decides the fee chips. A member with only caretaker links who names a landlord they are not linked to is treated as a caretaker (the server refuses anyway). The picker has no caption line above it (not added; the chips are the landlord names).
2. **Post a flat is unchanged for the fee.** It names no landlord, so the caretaker rule does not apply (a landlord posting their own flat with a fee is legal; a caretaker-only member who is also a landlord would otherwise lose the field). It already shows `e.message` for a refusal, which is the same sentence as `violations[0].message`. Not changed, not tested.
3. **The agency fee on a caretaker draft is sent as `agency_fee_bps: 0` and `agency_fee_minor: 0`**, and the live quote check is sent "agency fee 0%". Verified by the server's own answer (below), not by a captured request.
4. **Not seen on screen:** (a) the result screen after release ("₦x to Landlord · ₦y to You", screen 14); I did not run a deal to release. The fix is server-side (fee is 0 on the letting; `GET /lettings` for the caretaker's draft shows `agency_fee_minor 0`, hold = rent ₦1,200,000). That screen would now read "₦0 to You", not hidden. (b) A 422 `caretaker_fee` on screen (the UI no longer lets a caretaker send a fee; covered by a widget test only). (c) The "Landlord · Lock bank" row item 7: left as is.
5. **Item 1 also needed `kind` on the invite call.** The Settings caretaker tab sent no `kind`, so every invite was an agent invite. `AgentsRepository.invite(phone, {kind})` now sends `agent` or `caretaker`. (Not in your list; required for N6 to mean anything.)
6. **Flat detail avatar still shows the landlord's initials** ("LM" beside "Listed by Agent Bala · Caretaker"). Not fixed. The name lines are right.
7. The server name "Landlord Musa" makes the line read "Landlord Landlord Musa" in the sandbox data. The app prints "Landlord {name}" as asked.
8. **N5 grows the row.** When place plus unit does not fit on one line, the unit goes to a second line as "· Flat b24c" (with its dot). Row height goes from 74 px to about 94 px. At 390 px this happens for most rows that have a unit (e.g. "Barnawa GRA, Kaduna · Flat ecef" also dropped to two lines). A very long place is still cut with "..." on its own line ("Barnawa Extension Pha..."); the unit is never cut. Rows with no unit are unchanged. I changed the existing pitch test `holds_rows_test.dart` to a 720 px wide surface because the test font is 14 px per letter; on 390 px it now measures two lines.
9. `Your letting agent` sheet: the landlord's own agent line now reads "Your agents: …" (was "Linked: …"), and the member's own links are listed under it. The existing test text was updated.
10. Test-first: UI behaviours were red first (13 failing on first run). The data classes were written before the tests (they are only exercised through the screens). Mutations (each turned a test red, file restored byte-identical with `cmp`): dropping the caretaker `agencyFeeBps` (2 red), `isOpen` back to `!isTerminal` (1 red), unrelated-landlord fallback in `isCaretakerFor` (survived at first, test strengthened, then red), refund per-line strips shown again (1 red).
11. Not checked: dark mode, 360 px, a real device, the Explore dock with the keyboard, the 422 on screen, screen 14 after release.

## What changed

| Item | Files | Result |
|---|---|---|
| N2 | `agent_draft_screen.dart`, `member_profile.dart` (`CarrierLink`, `isCaretakerFor`, `isMixed`) | Caretaker: no 10/15 chips, "Caretaker: no agency fee (₦0)", "Your fee ₦0", pill "Caretaker", dock caption "You hand over the keys and enter the code. No agency fee."; sends fee 0. 422 `caretaker_fee` shows `violations[0].message`. |
| N1 | `listing_models.dart` (`ListedBy`, `ListingLandlord`), `flat_detail_screen.dart` | "Listed by {name} · Landlord/Agent/Caretaker", next line "Landlord {name}" (and "Landlord not yet linked" only when `linked` is false). Old wording when the server sends no `listed_by`. |
| N6 | `agents_repository.dart`, `agent_links_card.dart` | "{landlord_name} wants you as their {kind}."; "You are linked as {kind} to {landlord_name}" from `/me` `carrier_links`; sheet reloads `/me` after Accept. |
| N4 | `letting_view.dart` (`isOpen`, default true), `my_holds_screen.dart` | "N Active" and "Protected rent in hold" use `isOpen`; `isTerminal` untouched. |
| N3 | `virtual_account.dart` (`refundMessage`), `nip_checkout_screen.dart` | refund_due: one card line "Nothing more to send." plus the server sentence once; no "inbox as well" lines, no trustee/"~15 seconds" row when refund_due or no open account; pill reads "Refund", no clock. |
| N5 | `tubali_rows.dart` (`titleUnit`), `my_holds_screen.dart` | See deviation 8. |

## What I saw on screen (built app, 390 px, real sign-ins, dev server :8210)

Build: `public/app` rebuilt once from HEAD `5ec9cf6` (`flutter build web --base-href /app/`, 33 s, `TMPDIR=.tmp`); old build in `~/.Trash/app-before-fix7flutter-<epoch>`. Dev DB migrated with the pending `carrier_kinds` migration. Captures in `docs/ui/flutter-web/rebuild/fix-7-flutter/f7-*.png` (not committed; scripts `ui.mjs`, `api.mjs`, `seed.mjs`, `links.mjs` are). Agent Bala (08030000003) was linked through the API as caretaker to Landlord Musa and agent to Landlord Ngozi.

| Item | Seen? | What |
|---|---|---|
| 1 N2 | **Yes** | `f7-n2-0` (both landlords, chips shown, pill "Agent"), `f7-n2-1` (Landlord Musa picked: chips gone, "Caretaker: no agency fee (₦0)", pill "Caretaker", ₦0), `f7-n2-2` (Ngozi picked: chips back), `f7-n2-3` (filled). Send worked: screen text "Go to My Lettings / The landlord locks the deed next", and the API shows the draft with fee ₦0, hold ₦1,200,000. I could not view the final "draft ready" frame (the image reader returned the previous frame); the text dump of the screen confirms it. |
| 2 N1 | **Yes** | `f7-n1-flat-caretaker`: "Listed by Agent Bala · Caretaker" / "Landlord Landlord Musa · meter •••••••9310". Agent flat: "Listed by Agent Bala · Agent" / "Landlord Landlord Ngozi · meter •••••••5770" (text dump; image `f7-n1-flat-agent`). Landlord's own flat: "Listed by Landlord Musa · Landlord" / "Landlord · meter •••••••9310". No "not yet linked". |
| 3 N6 | **Yes** | `f7-n6-hauwa-invites`: "Landlord Ngozi wants you as their caretaker." and "Landlord Musa wants you as their agent." `f7-n6-bala-links`: "You are linked as caretaker to Landlord Musa", "You are linked as agent to Landlord Ngozi", plus "Your agents: Landlord Musa (default)". |
| 4 N4 | **Yes** | `f7-n4n5-hauwa-holds`: "4 Active", "₦5,160,000" with 3 "Money coming back" rows listed but not counted (3 open + 1 dispute + 1 new = 4 open; ₦1.2m + 3 x ₦1.32m). Tenant Amina: "37 Active" with 2 "Done" rows excluded (text dump). |
| 5 N3 | **Yes** | `f7-n3-refund`: card "MONEY COMING BACK / REFUND / ₦1,320,000.00 / Nothing more to send."; one strip "Your money is coming back" with the server sentence; sandbox strip; no trustee row, no "15 seconds", pill "Refund"; button "Refund on its way". |
| 6 N5 | **Yes** | `f7-n4n5-hauwa-holds`: "Barnawa Extension Pha..." on line 1, "· Flat b24c" on line 2; the "Flat ecef" row also has the unit on a second line. Row about 94 px. |

Servers: dev server on :8210 stopped (no listener). Free disk 43 GB.

Skipped / unchecked: the items under deviation 4 and 11. Risk: the landlord picker (deviation 1) is my reading of "decide when the landlord is known"; without a phone-to-name lookup in the API the app cannot know the landlord from the phone alone.
