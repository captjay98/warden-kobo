---
name: submission-checklist
description: Check the Kiroween 2026 submission requirements for Warden + Kobo and report what is missing. Use in the last two weeks before the deadline, and again the day before 4 Dec 2026.
---

# Submission checklist (deadline Fri 4 Dec 2026, 2:00 pm PT)

Check every item from the repo and the live sites, never from memory. Report PASS, FAIL or UNVERIFIED with evidence.
Then re-read the live Devpost rules page (https://kiroween.devpost.com/rules) and report any requirement missing from this list.

## Eligibility

- [ ] All work is from the Submission Period (30 Oct to 4 Dec 2026): first commit date from `git log --reverse`.
- [ ] Pre-existing code or work is disclosed in the README (frameworks and libraries are fine).
- [ ] Category: Skeleton Crew. One skeleton (the package), two distinct apps built on it (WaybillSafe, InputRun).

## Repository

- [ ] Public GitHub repository with the MIT `LICENSE` at the root (task 15.4; the owner pushes).
- [ ] `.kiro/` committed and not ignored: `git check-ignore -v .kiro/steering/product.md` prints nothing.
- [ ] No secrets in the tree or history: search `git log -p` for keys; no `.env` committed.

## Working project (judges may only read the text and watch the video, so these must also be shown there)

- [ ] Both live URLs load over HTTPS and stay up until at least 30 Jan 2027 00:00 UTC (judging ends 29 Jan 2027).
- [ ] Judge sign-up with the shared access code works on both apps; `JUDGE_ACCESS_UNTIL=2027-01-30T00:00:00Z`, cap 40.
- [ ] One deal end to end on each app; Break It and the Time Machine work; InputRun's agent runs with a key, and says so without one.
- [ ] Testing instructions written for the private Devpost field: both URLs, the access code, separate sign-up per app (task 15.7).

## Video and write-up

- [ ] Demo video under 3 minutes, public on YouTube or Vimeo, showing both apps, Break It, the shared-skeleton moment, and about 40 s of a real MCP session (task 15.5).
- [ ] Kiro write-up from evidence (run the `kiro-writeup` skill, task 15.6).
- [ ] Honesty notes present: Sandbox Processor, no live Paystack, CBN-licensed partner needed for production escrow, disputes decided by a person, "Sample Feed Mill Catalog".

## Optional bonus prizes (check the current wording on the rules page first)

- [ ] Bonus Blog Prize: public post on a third-party platform, written during the Submission Period, saying it is for Kiroween 2026. Build it from `docs/devlog.md`.
- [ ] Social Blitz: a public post that starts with `#KiroweenHackathon26`, on what you like about Kiro.
- [ ] Best Kiro Crew App: only if a separate Kiro Crew app repo exists.
