# Try to rob it: what Kiro's hooks taught me while I built a money skeleton

*I wrote this as part of the Kiroween 2026 hackathon (Skeleton Crew). I am Jamal Ibrahim Umar, and the project is Warden + Kobo.*

I built a Laravel package for money that moves only when the exact approved thing happens. Kiro CLI did most of the building. This post is about how, and about what went wrong.

## The problem

A buyer in Kaduna wants a ₦150,000 laptop from a vendor in Lagos. Neither will go first. A motor-park driver carries the box and cares about his ₦5,000 fee.

Any app that holds money for other people hits the same four problems. A payment notice that arrives twice must not count twice. A split between people must be all or nothing. What is paid must be exactly what was approved. Held money must always end up with someone.

Warden + Kobo solves these once. Kobo is an integer-kobo, double-entry ledger. Warden is an approval gate: a person approves the exact payload hash, and Warden checks it again when money moves. Escrow is the deal state machine, with a deadline on every state. Disputes are decided by a person.

Two separate apps use it. WaybillSafe is a chat vendor, a driver and a buyer. InputRun is an AI agent that drafts a farm-inputs order from a "Sample Feed Mill Catalog", which the farmer approves. The prices are made up. Everything runs on a sandbox processor, with no live Paystack and no real money.

## The heist

Each app has a game called "Try to Rob It (The Heist)". You are the thief, with a funded vault and a naive wallet holding the same kobo. Moves include a duplicate payment notice, a changed price, a swapped payout account, guessing the code (it locks for 15 minutes after five wrong tries), moving the clock, editing the approved text and adding a fee at the door. A counter reads "Stolen: ₦0". On 20 Nov the live counters showed WaybillSafe with 3 tried and InputRun with 2 tried. Both showed ₦0 stolen. Those are small numbers from a few visits, not a stress test.

Break It also has a Hostile MCP Agent. A real MCP client with a throwaway token tries to approve and pay, smuggles in a `payout_account` field, changes an approved order and swaps the payee's account. It sends the same calls to a deliberately naive MCP server and to Warden + Kobo. The naive wallet pays the attacker; Warden + Kobo pays ₦0 and leaves the deal for a person. The tests in both apps assert every step against real responses and database rows. The figure the drawer shows for the naive side is read from those rows (on InputRun I expect ₦374,000, two payments of ₦187,000, but the test only asserts more than ₦187,000, so confirm it on screen).

## What Kiro did

**Hooks that said no.** I counted refused writes with `grep -c '' .kiro/hooks/logs/blocks.jsonl`. The file had 153 lines when I verified the numbers on 21 Nov. Six are deliberate checks of the hooks. Most of the rest are the `protect-kiro` hook keeping agents away from the hooks themselves, so they show the guard working, not 150 mistakes. This is a real one:

```
money column 'amount' uses decimal(). Money is a bigInteger named *_minor (kobo).
```

The `mcp-draft-only` hook also stopped an InputRun tool field that would have let the agent set a price. I renamed the field. I never edited a hook to get past a block.

**Specs.** Four specs, 220 ticked task lines. A hook refuses a tick until the tests pass on that exact tree. On 21 Nov the suites read 1,042 (package), 363 (WaybillSafe) and 381 (InputRun) passed, and 114 of 114 local Playwright checks passed.

**Draft-only MCP.** "Your AI can draft. Only you can approve. Only Warden can pay." A hook, an AST architecture test and a registered-tools test all enforce it.

**A scoped deploy user.** I first deployed as the AWS root user. That was a mistake. Deploys now use an IAM user limited to `warden-kobo-*` resources. Its key went into a local profile and was never printed.

## Testing my own Kiro power

I wrote a Kiro power for the package. Then I tested it, with the counters written before run 1:

```
(a) hand-built new Warden/Escrow(...)
    without the power: 4 of 5 runs
    with the power:    0 of 5 runs   (one-sided Fisher p = 0.024)
```

The task was a yearly rent flow through an agent. Five runs per condition is small, it was one prompt, and I tested four counters without correcting for it. A second counter, self-approval, hit 3 runs without the power and none with it. All three hits matched a helper that reloads a saved draft. I read the code, and there were 0 real self-approvals, so I do not call that a finding.

My first test, three runs each, scored zero on every rule in both conditions. It showed nothing. A rule written before the runs was worth more than one I invented after reading them.

## What went wrong

**A 17.5 second first page.** After idle, WaybillSafe's landing took 17.5 s because the Aurora database had to resume. The landing is now a CloudFront cache hit and loads in about 0.9 s after idle. I did not fix the database. The first sign-in after a quiet spell still takes 17 to 19 s, and the form now says the database is waking.

**Landing pages that said too much.** WaybillSafe's was 1,752 words over 10 sections. InputRun's was 2,103 over 13. They explained the demo to judges instead of the product to its users. Landing v4 markets the product, keeps the judges to one section plus the heist, and moves detail to About pages (about 794 and 927 words now).

**Gaps in the hooks.** Writes made through the shell skip the write hooks, so Pest architecture tests are a second gate. One of my agents ran out of disk and I finished that work with single agents.

## Limits

There is no live Paystack. Holding customer funds in production needs a CBN-licensed escrow or trustee partner, so this is a ledger and approval-gate package, not a deposit holder. The text messages are simulated and appear in an in-app inbox.

## Try it

WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
InputRun: https://d3862plf5z5uoi.cloudfront.net

Code (MIT): https://github.com/captjay98/warden-kobo
Demo video: [VIDEO URL]

---

## Owner notes (delete before posting)

- Publish it somewhere public during the Submission Period, then paste the URL into the Devpost "Bonus Blog post URL" field. It must be about Kiro and say it was written for Kiroween 2026. It does.
- Recount before posting: `grep -c '' .kiro/hooks/logs/blocks.jsonl`. It reads more than 153 now because hooks keep logging; 153 is the verified 21 Nov figure in the Devpost draft. Six deliberate checks come from the Devpost draft; not recounted.
- The sentence "the form now says the database is waking" is in the code (commit 300365c, deployed 21 Nov; see `docs/notes/cold-start.md`), but the 20 Nov live measurement predates it and no live run on a paused cluster has seen it. Confirm on a cold visit.
- Live counters (3 tried, 2 tried, ₦0 stolen) were one read on 20 Nov. Re-read `/wk/heist-total` on both apps and update.
- Hostile agent figure: read the naive result off the Break It drawer on InputRun and put that number in the post (₦374,000 is expected but no recorded run states it).
- Replace https://github.com/captjay98/warden-kobo and [VIDEO URL]. Never paste the access code, tokens or passwords.
- 220 ticked tasks is the 21 Nov count across four specs. Tasks 15.4 and 15.5 are not ticked.
- MaiGida is not mentioned, on purpose.
- Check the word count after your edits (target 700 to 900, excluding these notes).
