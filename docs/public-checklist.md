# Public repository checklist (task 15.4)

Prepared 19 Nov 2026. Nothing here has been run: creating and pushing a public repository is the owner's call on the day. Replace `<name>` with the repository name you choose and `<owner>` with your GitHub user.

## State found before publishing

- `LICENSE` is at the root: MIT, "Copyright (c) 2026 Jamal Ibrahim Umar".
- README top section explains both apps and the skeleton, and links both live URLs and the judge instructions.
- `.gitignore` excludes `.env` and `.env.*` (except `.env.example` and `.env.testing`), `vendor/`, `node_modules/`, `review/`, `docs/ui/shots` PNG/JPG, `/.agents/`, `/.secrets/`, the kirocrew lock file and the devlog state file.
- Lock files: task 15.4 says "lock file ignored" and only the kirocrew settings lock is ignored. `composer.lock` and `package-lock.json` (apps and package) and `e2e/bun.lock` are tracked on purpose, so the pinned versions reproduce. Ignore them only if you want that and mean it: `git rm --cached` then add to `.gitignore`.
- Secret scan (no gitleaks or trufflehog installed; regex scan of the tracked files and of `git log --all -p`, 9.4 MB): no AWS keys, no `sk-` keys, no private keys, no GitHub or Slack tokens, no real access code or staff password. Hits were all benign: the AWS documentation example key in `ServerlessLintTest.php`, the e2e fixture code `JUDGE_ACCESS_CODE` in `e2e/`, throwaway test values in the tracked `.env.testing` files and `testbench.yaml`, and the words `AGENT_API_KEY=` in prose in `docs/spec-issues.md`. `docs/devpost-testing.md` holds only `<...>` placeholders in every commit.
- Worth knowing: the 12-digit AWS account id appears in `powers/warden-kobo/skills/deploy-to-aws/SKILL.md` (tracked, in 3 commits of history). It is an identifier, not a credential. Decide whether you mind; removing it from history needs a rewrite (`git filter-repo`), which is not needed for safety.
- Binaries: the largest tracked files are the lock files (up to 432 KB). The only binaries are 12 `.woff2` fonts (16 to 24 KB each) in the two apps. No images, video or archives are tracked today. The rehearsal screenshots in `docs/evidence/video-rehearsal/*.png` (about 2 MB) are git-ignored on purpose; the two that showed a token and codes (I4, W5) were deleted. `docs/evidence/video-rehearsal/` still holds REHEARSAL.md and results.json for committing.

## Order

1. Re-run the scan the day you publish (new commits since this check):
   ```
   git status --short
   git log --all -p | grep -cE 'AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE|sk-[A-Za-z0-9]{20,}|ghp_[A-Za-z0-9]{30,}'
   git ls-files | grep -E '(^|/)\.env($|\.)|\.secrets'
   ```
   Expect `AKIA` count 1 (the documented example key), and only `.env.example` and `.env.testing` listed. Optional, stronger: `brew install gitleaks && gitleaks detect --redact`.
2. Check the README links (both CloudFront URLs open, `docs/devpost-testing.md` exists) and the `LICENSE`.
3. Commit everything you want public on `build` and merge to `main`:
   ```
   git status --short
   php .kiro/hooks/tests/run.php
   ```
4. Create the public repository and push (this is the irreversible step):
   ```
   gh auth status
   gh repo create <owner>/<name> --public --source=. --remote=origin --description "Warden + Kobo: a Laravel skeleton for money that moves only when the exact approved thing happens (Kiroween 2026)"
   git push -u origin main
   git push origin build   # only if you want the build branch public too
   ```
5. Topics and description:
   ```
   gh repo edit <owner>/<name> --add-topic laravel --add-topic livewire --add-topic escrow --add-topic ledger --add-topic mcp --add-topic kiro --add-topic kiroween
   ```
6. Verify in a private browser window: `https://github.com/<owner>/<name>` shows `LICENSE` (MIT badge in the sidebar), the folders `waybill-safe`, `input-run`, `packages` and `.kiro`, and no `.env`.
   ```
   gh repo view <owner>/<name> --json licenseInfo,visibility,url
   ```
7. Update Devpost with the repository URL, then tick 15.4 in `tasks.md` once the page checks pass.
