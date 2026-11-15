# Spec issues

Format: task id, what is wrong, suggested fix.

## 1.2 Laravel 13 vs PHP 8.4

No conflict. `laravel/framework` 13.42.0 requires PHP ^8.3; PHP 8.4.22 satisfies it. The risk
noted earlier ("Laravel 13 may need newer PHP than 8.4") did not materialise.

## 1.2 / 1.5 Pest version

Pest 5.x (5.3.6) requires PHPUnit ^13.4.7 and PHP ^8.4; Laravel 13.42.0 dev-requires PHPUnit
^12.5.12. Suggested fix: pin Pest 4.x (4.7.x requires PHPUnit ^12.5.24) at task 1.5. Not a spec error;
recorded so 1.5 does not pick 5.x.

## 1.3 Package version for the path repository

The package `composer.json` carries `"version": "0.1.0"` so the apps can require an exact pin
(`0.1.0`) from a path repository instead of a dev branch constraint. Composer advises against a
hard-coded version for registry packages; it is the literal way to satisfy "pins are exact" for a path repo.
