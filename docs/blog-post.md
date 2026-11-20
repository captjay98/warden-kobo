# Try to rob it: what Kiro's hooks taught me while I built a money skeleton

*I wrote this as part of the Kiroween 2026 hackathon (Skeleton Crew). I am Jamal Ibrahim Umar, and the project is Warden + Kobo.*

I built a Laravel package for money that moves only when the exact approved thing happens. Kiro CLI did most of the building. This post is about how, and about what went wrong.

## The problem

A buyer in Kaduna wants a ₦150,000 laptop from a vendor in Lagos. Neither will go first. A motor-park driver carries the box and cares about his ₦5,000 fee.

Any app that holds money for other people hits the same four problems. A payment notice that arrives twice must not count twice. A split between people must be all or nothing. What is paid must be exactly what was approved. Held money must always end up with someone.

Warden + Kobo solves these once. Kobo is an integer-kobo, double-entry ledger. Warden is an approval gate: a person approves the exact payload hash, and Warden checks it again when money moves. Escrow is the deal state machine, with a deadline on every state. Disputes are decided by a person.

Two separate apps use it. WaybillSafe is a chat vendor, a driver and a buyer. InputRun is an AI agent that drafts a farm-inputs order from a "Sample Feed Mill Catalog", which the farmer approves. The prices are made up. Everything runs on a sandbox processor, with no live Paystack and no real money.

## The heist

Each app has a game called "Try to rob it". You are the thief. There are five attacks, such as a duplicate payment notice, a changed price and a swapped payout account. A counter reads "N0 stolen". On 20 Nov the live counters showed WaybillSafe with 3 tried and InputRun with 2 tried. Both showed ₦0 stolen. Those are small numbers from a few visits, not a stress test.

## What Kiro did

**Hooks that said no.** I counted refused writes with `grep -c '' .kiro/hooks/logs/blocks.jsonl`. The file has 154 lines. Six are deliberate checks of the hooks. Most of the rest are the `protect-kiro` hook keeping agents away from the hooks themselves, so they show the guard working, not 150 mistakes. This is a real one:

```
money column 'amount' uses decimal(). Money is a bigInteger named *_minor (kobo).
```

The `mcp-draft-only` hook also stopped an InputRun tool field that would have let the agent set a price. I renamed the field. I never edited a hook to get past a block.

**Specs.** Three specs, 206 ticked tasks. A hook refuses a tick until the tests pass on that exact tree.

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

**Landing pages that said too much.** WaybillSafe's was 1,752 words over 10 sections. InputRun's was 2,103 over 13. I cut each to five sections and about 345 words. The detail moved to an About page.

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
- Recount before posting: `grep -c '' .kiro/hooks/logs/blocks.jsonl`. It read 154 on 20 Nov, and one of those was a blocked shell command I ran while refreshing this draft. The 153 in the Devpost draft excludes it. Six deliberate checks come from the Devpost draft; not recounted.
- The sentence "the form now says the database is waking" comes from your brief. The 20 Nov measurement note says the sign-in form showed no waiting message, and I found no devlog entry for the change. Confirm it is deployed.
- Live counters (3 tried, 2 tried, ₦0 stolen) were one read on 20 Nov. Re-read `/wk/heist-total` on both apps and update.
- Replace https://github.com/captjay98/warden-kobo and [VIDEO URL]. Never paste the access code, tokens or passwords.
- 206 ticked tasks is the count at HEAD 85cc708. Tasks 15.4 and 15.5 are not ticked.
- MaiGida is not mentioned, on purpose.
- Check the word count after your edits (target 700 to 900, excluding these notes).
