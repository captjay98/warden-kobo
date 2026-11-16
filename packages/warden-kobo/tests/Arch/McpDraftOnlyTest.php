<?php

declare(strict_types=1);

use WardenKobo\Tests\Support\DraftOnlyScan;
use WardenKobo\Tests\Support\SourceScan;

// 9B.2 (b), design 19.10(a): the MCP door is draft-only. Class-level rule plus an AST scan; the scan is proven to see a violation.

$root = dirname(__DIR__, 4);
$scoped = function () use ($root): array {
    $files = SourceScan::files($root.'/packages/warden-kobo/src/Mcp', ['php']);
    foreach (['waybill-safe', 'input-run'] as $app) {
        foreach (['app/Mcp', 'app/Agent'] as $dir) {
            $files = array_merge($files, SourceScan::files($root.'/'.$app.'/'.$dir, ['php']));
        }
    }

    return $files;
};

arch('MCP tools use no gate, escrow, ledger or code classes')
    ->expect('WardenKobo\Mcp')
    ->not->toUse([
        'WardenKobo\Warden\Warden', 'WardenKobo\Escrow\Escrow', 'WardenKobo\Kobo',
        'WardenKobo\Escrow\CodeIssuer', 'WardenKobo\Escrow\CodeEntry', 'WardenKobo\Workspace\Workspace',
        // R22, R23 (design 20.13): an AI never claims an invite, adds a party, creates a grant or accepts a carrier.
        'WardenKobo\Invites', 'WardenKobo\Parties',
    ])
    ->ignoring('WardenKobo\Mcp\Gateway\DraftGateway');

it('finds no approve, execute, ledger or dynamic call in any MCP or agent file', function () use ($scoped) {
    $hits = [];
    foreach ($scoped() as $file) {
        foreach (DraftOnlyScan::violations((string) file_get_contents($file)) as $v) {
            $hits[] = basename($file).': '.$v;
        }
    }

    expect($hits)->toBe([]);
});

it('the scan reports a tool that calls Warden::approve, so it cannot pass by scanning nothing', function () {
    $code = (string) file_get_contents(dirname(__DIR__).'/Fixtures/mcp/ApproveOrderTool.php.txt');

    expect(DraftOnlyScan::violations($code))->toContain('line 11: call to approve()');
});

it('the scan reports a tool that uses Invites or PartyGate, so the new forbidden classes are enforced', function () {
    $code = (string) file_get_contents(dirname(__DIR__).'/Fixtures/mcp/ClaimInviteTool.php.txt');

    expect(implode("\n", DraftOnlyScan::violations($code)))->toContain('forbidden class Invites')->toContain('forbidden class PartyGate');
});

it('the scan reports dynamic calls and ledger table access', function () {
    $code = (string) file_get_contents(dirname(__DIR__).'/Fixtures/mcp/DynamicCallTool.php.txt');

    expect(implode("\n", DraftOnlyScan::violations($code)))->toContain('dynamic method call')->toContain('DB::table on a ledger table');
});

it('mutation proof: adding Warden::execute to a real tool turns the scan red', function () use ($scoped) {
    $real = (string) file_get_contents(dirname(__DIR__, 2).'/src/Mcp/Tools/DraftTool.php');
    $mutated = preg_replace('/(final|abstract) class (\w+)[^{]*\{/', '$0 public function leak($w, $d, $p) { $w->execute($d, $p, "k"); }', $real, 1);

    expect($scoped())->not->toBe([])->and(DraftOnlyScan::violations((string) $mutated))->not->toBe([]);
});

it('the draft gateway implementation calls exactly draft, previewPayload and cancelDraft on Warden', function () {
    $file = dirname(__DIR__, 2).'/src/Mcp/Gateway/DraftGateway.php';

    expect(is_file($file))->toBeTrue();
    $methods = DraftOnlyScan::methodsCalled((string) file_get_contents($file));
    expect(array_values(array_intersect($methods, ['draft', 'previewPayload', 'cancelDraft', 'approve', 'execute', 'apply', 'placeHold', 'capture', 'refund', 'freeze', 'advance', 'issue', 'enter'])))
        ->toBe(['cancelDraft', 'draft', 'previewPayload']);
});
