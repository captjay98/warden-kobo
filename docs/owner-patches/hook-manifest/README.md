# Owner patch: hook integrity manifest

Idea taken from Tatsuniya (a recorded hash file plus a check at the end of every turn). `protect-kiro` blocks an edit to a hook as it is attempted; it cannot see every shell form, or an editor outside Kiro. A recorded hash of every owner-only file catches those after the fact.

Owner only (hooks are owner-only; an agent did not apply this). From the repo root:

1. Put `manifest.php` from this folder at `.kiro/hooks/scripts/manifest.php`.
2. Put `manifest-check.json` from this folder at `.kiro/hooks/manifest-check.json`.
3. Record the hashes after you have reviewed the hooks: `MANIFEST_OWNER_EDIT=1 php .kiro/hooks/scripts/manifest.php --write`
4. Check: `php .kiro/hooks/scripts/manifest.php --check` prints `manifest ok: N protected files match` and exits 0.
5. After every intended hook edit, repeat step 3 and commit the lock file `.kiro/hooks/manifest.lock`.

Verified: the script was run against a scratch tree on 18 Nov 2026 (missing manifest exit 1; `--write` without the variable exit 3; a recorded tree exit 0; a changed file and an added file exit 1 with both named; `logs/` ignored). Not verified: that Kiro treats a non-zero exit from a Stop hook as blocking, and the hook has not run inside Kiro.

Optional: add a case to the hook tests that builds a scratch tree as above. Not written, because the tests are owner-only.
