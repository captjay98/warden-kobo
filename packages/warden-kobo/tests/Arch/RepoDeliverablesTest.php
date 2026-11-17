<?php

declare(strict_types=1);

// 14.4 gap closers (R1.1, R1.2, R1.4, R1.5, R2.1, R2.5, R17.1-R17.3, R17.5): the repository layout, the pinned versions and the
// honesty notes are facts about files, so a test pins them instead of a person remembering to check.

$root = dirname(__DIR__, 4);
$read = static fn (string $path): string => (string) file_get_contents($root.'/'.$path);

it('has the layout of R1.1 and an MIT licence', function () use ($root, $read) {
    foreach (['.kiro', 'packages/warden-kobo', 'waybill-safe', 'input-run'] as $dir) {
        expect(is_dir("{$root}/{$dir}"))->toBeTrue("{$dir} is missing");
    }
    foreach (['LICENSE', 'README.md'] as $file) {
        expect(is_file("{$root}/{$file}"))->toBeTrue("{$file} is missing");
    }
    expect($read('LICENSE'))->toContain('MIT License')->toContain('Jamal Ibrahim Umar');
});

it('installs the package through a path repository in each app and neither app names the other (R1.2)', function () use ($read) {
    foreach (['waybill-safe' => 'input-run', 'input-run' => 'waybill-safe'] as $app => $other) {
        $composer = json_decode($read("{$app}/composer.json"), true, flags: JSON_THROW_ON_ERROR);
        $paths = array_values(array_filter($composer['repositories'] ?? [], fn (array $r): bool => ($r['type'] ?? '') === 'path'));

        expect($paths)->toHaveCount(1)->and($paths[0]['url'])->toBe('../packages/warden-kobo')
            ->and($composer['require'])->toHaveKey('warden-kobo/warden-kobo')
            ->and(json_encode($composer))->not->toContain($other);
    }
});

it('records in the README the exact Laravel, Livewire and PHP versions the apps pin (R2.1)', function () use ($read) {
    $readme = $read('README.md');
    foreach (['waybill-safe', 'input-run'] as $app) {
        $require = json_decode($read("{$app}/composer.json"), true, flags: JSON_THROW_ON_ERROR)['require'];

        expect($require['laravel/framework'])->toMatch('/^\d+\.\d+\.\d+$/')->and($require['livewire/livewire'])->toMatch('/^\d+\.\d+\.\d+$/')
            ->and($readme)->toContain("| Laravel (`laravel/framework`) | {$require['laravel/framework']} |")
            ->and($readme)->toContain("| Livewire | {$require['livewire/livewire']} |");
    }
    expect($readme)->toMatch('/\| PHP \| 8\.4\.\d+ \|/');
});

it('builds the UI with Livewire in both apps (R2.5)', function () use ($root) {
    foreach (['waybill-safe', 'input-run'] as $app) {
        expect(glob("{$root}/{$app}/app/Livewire/*.php"))->not->toBeEmpty()
            ->and(file_get_contents("{$root}/{$app}/routes/web.php"))->toContain('App\\Livewire');
    }
});

it('has no commit before the 30 Oct 2026 start (R1.5)', function () use ($root) {
    $first = trim((string) shell_exec('git -C '.escapeshellarg($root).' log --reverse --format=%aI 2>/dev/null | head -n 1'));
    if ($first === '') {
        $this->markTestSkipped('not a git checkout');
    }

    expect(strtotime($first))->toBeGreaterThanOrEqual(strtotime('2026-10-30T00:00:00Z'));
});

it('carries the honesty notes of R17 and the MCP sentence in the README (R1.4, R17.1, R17.2, R17.3, R17.5)', function () use ($read) {
    $readme = $read('README.md');

    expect($readme)->toContain('## Architecture')->toContain('## Honesty notes')
        ->and($readme)->toContain('deterministic **Sandbox Processor Driver**')->toContain('There is no live Paystack')
        ->and($readme)->toContain('Paystack Split and Transfers do not give multi-day escrow on their own')
        ->and($readme)->toContain('**CBN-licensed escrow or trustee partner**')->toContain('not a deposit holder')
        ->and($readme)->toContain('Disputes are decided by a person')
        ->and($readme)->toContain('Your AI can draft. Only you can approve. Only Warden can pay.')
        ->and($readme)->toContain("buyer's own payment authentication")->toContain('Your AI cannot approve, even with the link');
});
