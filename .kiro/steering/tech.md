---
inclusion: always
---

# Tech

- Stack: current stable PHP, Laravel and Livewire (exact versions recorded in the README and each composer.json at task 1.2; pins are exact, never ranges). Livewire for UI unless a recorded design decision says otherwise.
- Database: PostgreSQL only. SQLite is never used for any test that asserts locking or concurrency (SELECT ... FOR UPDATE is part of the proof). Concurrency tests use their own wk_* databases; DB_DATABASE is overridable by env.
- Tests: Pest in all three projects. Property tests use a pinned library if it supports the PHP version, else seeded generators (tests/Support/Gen.php) that print the seed on failure.
- Red first: write the failing test, watch it fail, then implement.
- Commands: `composer test` in each project (fails if the driver is not pgsql); `php .kiro/hooks/tests/run.php` before every commit; dev server with `PHP_CLI_SERVER_WORKERS=8 php artisan serve`.
- Time comes from the Clock classes only; no now() or Carbon::now() in src/Escrow, src/Warden, src/Kobo.
- Dependencies pinned exactly. No third-party fonts at runtime (font-src 'self').
