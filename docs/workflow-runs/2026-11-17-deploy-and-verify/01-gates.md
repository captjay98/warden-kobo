# 01 Gates: GATES PASS

| Command | Database | Passed | Failed | Skipped | Exit code |
|---|---|---|---|---|---|
| `php .kiro/hooks/tests/run.php` | none | 91 | 0 | 0 | 0 |
| `DB_DATABASE=wk_s20w_pkg composer test` (packages/warden-kobo) | wk_s20w_pkg | 884 | 0 | 0 (1 todo) | not captured (output was piped); summary shows no failures |
| `DB_DATABASE=wk_s20w_ws composer test` (waybill-safe) | wk_s20w_ws | 229 | 0 | 1 | 0 |
| `DB_DATABASE=wk_s20w_ir composer test` (input-run) | wk_s20w_ir | 260 | 0 | 1 | 0 |

Hook run: 91 is the count of PASS lines; it ended with "All hook checks passed."
Package summary line: `Tests: 1 todo, 884 passed (10010 assertions)`.

## Failures

None.
