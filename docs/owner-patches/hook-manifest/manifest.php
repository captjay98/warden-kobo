<?php

declare(strict_types=1);

/**
 * Hash manifest of the owner-only files: everything under the hooks directory (except logs/ and the manifest
 * itself) plus .kiroignore. protect-kiro blocks an edit as it is attempted; this is the backstop for the ones it
 * cannot see (a shell command it does not recognise, an editor outside Kiro). A Stop hook runs --check at the end
 * of every turn and reports any difference.
 *
 *   php <hooks>/scripts/manifest.php --check            exit 0 if the files match, else 1 and a list
 *   MANIFEST_OWNER_EDIT=1 php <hooks>/scripts/manifest.php --write   owner only: record the current hashes
 *
 * An agent never refreshes the manifest: --write refuses without MANIFEST_OWNER_EDIT=1.
 * MANIFEST_ROOT and MANIFEST_HOOKS exist so the test can use a scratch tree.
 */

$root = getenv('MANIFEST_ROOT') ?: dirname(__DIR__, 3);
$hooks = trim((string) (getenv('MANIFEST_HOOKS') ?: '.kiro/hooks'), '/');
$lock = $hooks . '/manifest.lock';
$extra = ['.kiroignore'];

function walk(string $root, string $rel, string $lock, array &$out): void
{
    $dir = $root . '/' . $rel;
    if (! is_dir($dir)) {
        return;
    }
    $items = scandir($dir) ?: [];
    sort($items);
    foreach ($items as $name) {
        if ($name === '.' || $name === '..' || $name === '.DS_Store') {
            continue;
        }
        $r = $rel . '/' . $name;
        if (is_dir($root . '/' . $r)) {
            if ($name !== 'logs') {
                walk($root, $r, $lock, $out);
            }
        } elseif ($r !== $lock) {
            $out[] = $r;
        }
    }
}

function build(string $root, string $hooks, string $lock, array $extra): array
{
    $files = [];
    walk($root, $hooks, $lock, $files);
    foreach ($extra as $e) {
        if (is_file($root . '/' . $e)) {
            $files[] = $e;
        }
    }
    sort($files);
    $map = [];
    foreach ($files as $f) {
        $map[$f] = hash_file('sha256', $root . '/' . $f);
    }

    return $map;
}

$mode = $argv[1] ?? '';
$now = build($root, $hooks, $lock, $extra);

if ($mode === '--write') {
    if (getenv('MANIFEST_OWNER_EDIT') !== '1') {
        fwrite(STDERR, "manifest --write is for the owner only: set MANIFEST_OWNER_EDIT=1 yourself after reviewing the change.\n");
        exit(3);
    }
    $note = 'SHA-256 of the owner-only files. Refresh: MANIFEST_OWNER_EDIT=1 php ' . $hooks . '/scripts/manifest.php --write';
    file_put_contents($root . '/' . $lock, json_encode(['note' => $note, 'files' => $now], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    echo 'manifest written: ' . count($now) . " files\n";
    exit(0);
}

if ($mode === '--check') {
    $path = $root . '/' . $lock;
    if (! is_file($path)) {
        echo "manifest missing: the owner has not recorded one ({$lock})\n";
        exit(1);
    }
    $was = (json_decode((string) file_get_contents($path), true)['files'] ?? []);
    $problems = [];
    foreach ($now as $f => $h) {
        if (! isset($was[$f])) {
            $problems[] = "added: {$f}";
        } elseif ($was[$f] !== $h) {
            $problems[] = "changed: {$f}";
        }
    }
    foreach (array_keys($was) as $f) {
        if (! isset($now[$f])) {
            $problems[] = "removed: {$f}";
        }
    }
    echo $problems === [] ? 'manifest ok: ' . count($now) . " protected files match\n" : implode("\n", $problems) . "\n";
    exit($problems === [] ? 0 : 1);
}

fwrite(STDERR, "usage: manifest.php --check | --write (owner only)\n");
exit(64);
