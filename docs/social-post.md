# Social Blitz post draft

Not yet posted. The owner posts it and adds the link, the demo video (not yet recorded: filming, owner, scheduled) and the repository (not yet public: public repo push, owner, scheduled).

## Post

#KiroweenHackathon26

My favourite thing about Kiro: hooks that say no. I built Warden + Kobo, a Laravel skeleton for money that moves only when the exact approved thing happens. A hook refused 133 of my writes (counted from `.kiro/hooks/logs/blocks.jsonl`). One of them was a decimal money column. It made me use integer kobo from day one.

Two apps on one package: WaybillSafe and InputRun. Press Break It and a naive wallet pays ₦154,000 after a price edit, and Warden pays ₦0.

Sandbox money only. Try it: https://dxbgjfmwujnbl.cloudfront.net

## Notes for the owner

- The post must start with `#KiroweenHackathon26`. It does.
- The count 133 was read from the file on 19 Nov 2026. Recount with `grep -c '' .kiro/hooks/logs/blocks.jsonl` before posting, because it grows every session.
- 6 of the 133 are deliberate checks of the hooks, so say "refused" and not "caught my mistakes". The decimal column block is a real one (15 Nov 2026).
