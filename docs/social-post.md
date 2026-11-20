# Social Blitz post draft

## X post

#KiroweenHackathon26 I built Warden + Kobo with Kiro: a Laravel skeleton for money that moves only when the exact approved thing happens. Try to rob it: five attacks, counter "₦0 stolen". https://dxbgjfmwujnbl.cloudfront.net [VIDEO URL]

## LinkedIn version (longer)

#KiroweenHackathon26

I built Warden + Kobo for Kiroween 2026: one Laravel package for money that moves only when the exact approved thing happens, and two separate apps on it. WaybillSafe is for chat vendors, drivers and buyers. InputRun lets an AI agent draft a farm-inputs order that the farmer approves.

Each app has a game called "Try to rob it". You get five attacks. On 20 Nov the live counters read 3 tried on WaybillSafe, 2 tried on InputRun, and ₦0 stolen.

What Kiro did for me: hooks refused 154 of my writes (counted from the repo's block log, six of them deliberate tests of the hooks). One was a decimal money column, so I used integer kobo from day one. In a pre-registered test of my Kiro power, Kiro hand-built the payment parts in 4 of 5 runs without the power and 0 of 5 with it (p = 0.024, only 5 runs each).

Sandbox money only. No live payments.

WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
InputRun: https://d3862plf5z5uoi.cloudfront.net
Code: https://github.com/captjay98/warden-kobo
Video: [VIDEO URL]

---

## Owner notes (delete before posting)

- The post must start with `#KiroweenHackathon26`. Both versions do. Paste the posted URL into the Devpost "Social Blitz post URL" field.
- Count the X version after you paste the real URLs. X counts any link as 23 characters, so replace [VIDEO URL] and recheck. Drop the video link or the demo link if it runs long.
- Recount refused writes: `grep -c '' .kiro/hooks/logs/blocks.jsonl`. It read 154 on 20 Nov, including one command I ran while refreshing the drafts. The Devpost draft says 153. The LinkedIn version names the number, so update it.
- Re-read the live counters (`/wk/heist-total` on both apps) and update the LinkedIn text.
- Tag Kiro if you like. I did not add handles because I could not verify them.
- MaiGida is not mentioned, on purpose. Never paste the access code, tokens or passwords.
