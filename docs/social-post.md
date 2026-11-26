# Social Blitz post draft

## X post

#KiroweenHackathon26 I built Warden + Kobo with Kiro: a Laravel skeleton for money that moves only when the exact approved thing happens. Try to Rob It (The Heist), or send in a hostile MCP agent: counter "₦0 stolen". https://dxbgjfmwujnbl.cloudfront.net [VIDEO URL]

## LinkedIn version (longer)

#KiroweenHackathon26

I built Warden + Kobo for Kiroween 2026: one Laravel package for money that moves only when the exact approved thing happens, and two separate apps on it. WaybillSafe is for chat vendors, drivers and buyers. InputRun lets an AI agent draft a farm-inputs order that the farmer approves.

Each app has a game called "Try to Rob It (The Heist)", and Break It adds a Hostile MCP Agent that tries to approve, smuggle a payout account and swap the payee: the naive wallet pays the attacker, Warden + Kobo pays ₦0. On 25 Nov the live heist counters read 19 tried on WaybillSafe, 14 tried on InputRun, and ₦0 stolen. Both landing pages are now v4: they sell the product, not the demo.

What Kiro did for me: hooks refused 162 of my writes (six of them deliberate tests of the hooks). One was a decimal money column, so I used integer kobo from day one. 220 spec tasks are ticked, and on 21 Nov the suites read 1,042 / 363 / 381 passed and 114 of 114 local Playwright checks passed. In a pre-registered test of my Kiro power, Kiro hand-built the payment parts in 4 of 5 runs without the power and 0 of 5 with it (p = 0.024, only 5 runs each).

Sandbox money only. No live payments.

WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
InputRun: https://d3862plf5z5uoi.cloudfront.net
Code: https://github.com/captjay98/warden-kobo
Video: [VIDEO URL]

---

## Owner notes (delete before posting)

- The post must start with `#KiroweenHackathon26`. Both versions do. Paste the posted URL into the Devpost "Social Blitz post URL" field.
- Count the X version after you paste the real URLs. X counts any link as 23 characters, so replace [VIDEO URL] and recheck. Drop the video link or the demo link if it runs long.
- Recount refused writes: `grep -c '' .kiro/hooks/logs/blocks.jsonl`. It read 162 on 25 Nov (153 was the 21 Nov figure in the Devpost draft) and keeps growing because hooks keep logging. The LinkedIn version names the number, so update it if you recount.
- Live counters were read on 25 Nov (`/wk/heist-total`: 19 and 14 tried, ₦0 stolen). Re-read both apps before posting and update the LinkedIn text.
- Tag Kiro if you like. I did not add handles because I could not verify them.
- MaiGida is not mentioned, on purpose. Never paste the access code, tokens or passwords.
