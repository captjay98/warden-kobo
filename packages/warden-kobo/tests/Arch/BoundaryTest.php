<?php

declare(strict_types=1);

use WardenKobo\Tests\Support\SourceScan;

// 9.1 (R3.1, R12.2): package stays neutral, money stays integer, apps stay out of the ledger.

$pkg = dirname(__DIR__, 2);
$root = dirname($pkg, 2);
$pkgDirs = ['src', 'config', 'database', 'resources', 'routes'];

$pkgFiles = function () use ($pkg, $pkgDirs): array {
    $all = [];
    foreach ($pkgDirs as $d) {
        $all = array_merge($all, SourceScan::files($pkg . '/' . $d, ['php', 'js', 'css']));
    }

    return $all;
};

$appFiles = function (string $app) use ($root): array {
    $all = [];
    foreach (['app', 'routes', 'resources', 'config', 'database'] as $d) {
        $all = array_merge($all, SourceScan::files($root . '/' . $app . '/' . $d, ['php']));
    }

    return $all;
};

const WK_APP_WORDS = '/\b(vendor|park|parks|feed\s*mill|farmer|farm\s*gate|haulage|waybill|waybillsafe|inputrun|input-run)\b/i';

it('keeps app words out of packages/', function () use ($pkgFiles) {
    // "vendor/" as a path segment is Composer's, not an app word.
    $hits = [];
    foreach ($pkgFiles() as $f) {
        $text = (string) preg_replace('#vendor/|vendor\\\\#i', '', (string) file_get_contents($f));
        if (preg_match(WK_APP_WORDS, $text, $m) === 1) {
            $hits[] = $f . ': ' . $m[0];
        }
    }
    expect($hits)->toBe([]);
});

it('detects an app word (scanner self-check)', function () {
    expect(preg_match(WK_APP_WORDS, 'the Motor Park driver'))->toBe(1);
    expect(preg_match(WK_APP_WORDS, 'the carrier'))->toBe(0);
});

it('uses no float, double or decimal money types in the package', function () use ($pkg) {
    $migrations = SourceScan::files($pkg . '/database');
    expect(SourceScan::matches($migrations, '/->(float|double|decimal|unsignedDecimal)\s*\(/'))->toBe([]);

    $src = SourceScan::files($pkg . '/src');
    expect(SourceScan::matches($src, '/\b(floatval|doubleval)\s*\(|\(\s*(float|double)\s*\)|\bfloat\s+\$\w*(minor|kobo|amount)/i'))->toBe([]);
    expect(SourceScan::matches($src, '/\b(float|double)\s+\$\w*(minor|kobo)\w*/i'))->toBe([]);
});

it('keeps every money column a bigInteger ending in _minor', function () use ($pkg) {
    $bad = [];
    foreach (SourceScan::files($pkg . '/database') as $f) {
        foreach (explode("\n", (string) file_get_contents($f)) as $line) {
            if (preg_match("/->(\w+)\(\s*'(\w*_minor)'/", $line, $m) === 1 && $m[1] !== 'bigInteger') {
                $bad[] = basename($f) . ': ' . trim($line);
            }
        }
    }
    expect($bad)->toBe([]);
});

dataset('apps', ['waybill-safe', 'input-run']);

it('lets no app use Kobo models or internals', function (string $app) use ($appFiles) {
    expect(SourceScan::matches($appFiles($app), '/WardenKobo\\\\Kobo\\\\(Models|LedgerTx)\b|use\s+WardenKobo\\\\Kobo\\\\Models/'))->toBe([]);
})->with('apps');

it('lets no app write ledger tables', function (string $app) use ($appFiles) {
    $tables = 'kobo_accounts|kobo_postings|kobo_entries|kobo_holds|escrow_events|escrow_deals|escrow_codes|escrow_code_attempts|warden_approvals|warden_drafts';
    $pattern = '/(DB::table|->table|from|into|update|join)\s*\(?\s*[\'"` ]?(' . $tables . ')\b/i';
    $files = array_filter($appFiles($app), fn ($f) => ! str_contains($f, '/database/migrations/'));
    expect(SourceScan::matches($files, $pattern))->toBe([]);
})->with('apps');

it('lets no app import the other', function () use ($appFiles) {
    expect(SourceScan::matches($appFiles('waybill-safe'), '/\bInputRun\\\\|\binput-run\b/i'))->toBe([]);
    expect(SourceScan::matches($appFiles('input-run'), '/\bWaybillSafe\\\\|\bwaybill-safe\b/i'))->toBe([]);
})->skip(fn () => false);

it('detects ledger-table writes and cross-app imports (scanner self-check)', function () {
    $tmp = sys_get_temp_dir() . '/wk-boundary-' . bin2hex(random_bytes(4)) . '.php';
    file_put_contents($tmp, "<?php DB::table('kobo_entries')->insert([]); use App\\X; // WaybillSafe\\Y");
    expect(SourceScan::matches([$tmp], '/(DB::table|->table)\s*\(\s*[\'"](kobo_entries)\b/'))->not->toBe([]);
    expect(SourceScan::matches([$tmp], '/\bWaybillSafe\\\\/'))->not->toBe([]);
    unlink($tmp);
});
