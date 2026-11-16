<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Mcp\McpRegistry;
use WardenKobo\Testing\RegisteredToolsCheck;
use WardenKobo\Tests\Support\LedgerSeed;

// 9B.2 (c), (d): the registered-tools check, its deliberately bad fake, and the append-only audit table.

uses(DatabaseMigrations::class);

function wkTool(string $name, bool $readOnly = true, array $props = ['order_ref']): array
{
    return ['name' => $name, 'read_only' => $readOnly, 'destructive' => false, 'open_world' => false, 'properties' => $props];
}

it('passes a clean server whose tools equal the reviewed list', function () {
    $tools = [wkTool('search_catalog'), wkTool('draft_order', false, ['lines']), wkTool('cancel_draft', false, ['order_ref'])];

    expect(RegisteredToolsCheck::violations($tools, ['search_catalog', 'draft_order', 'cancel_draft']))->toBe([]);
});

it('fails on a tool that is not in the reviewed list, and on one that is missing', function () {
    $v = RegisteredToolsCheck::violations([wkTool('search_catalog'), wkTool('surprise')], ['search_catalog', 'compare_offers']);

    expect(implode("\n", $v))->toContain('extra [surprise]')->toContain('missing [compare_offers]');
});

it('the deliberately bad fake server with approve_order goes red', function () {
    $bad = [wkTool('approve_order', false), wkTool('release_payment', false), wkTool('get_codes')];

    $v = implode("\n", RegisteredToolsCheck::violations($bad, ['approve_order', 'release_payment', 'get_codes']));

    expect($v)->toContain("'approve_order' has the denied word 'approve'")->toContain("denied word 'release'")->toContain("denied word 'codes'");
});

it('fails on wrong annotations and on account-like property names', function () {
    $v = implode("\n", RegisteredToolsCheck::violations([
        wkTool('search_catalog', false),
        ['name' => 'draft_order', 'read_only' => false, 'destructive' => true, 'open_world' => false, 'properties' => ['payout_account']],
    ], ['search_catalog', 'draft_order']));

    expect($v)->toContain("'search_catalog' must be read-only")->toContain("'draft_order' must be read_only=false, destructive=false, open_world=false")->toContain("'payout_account'");
});

it('allows a reviewed property exception', function () {
    expect(RegisteredToolsCheck::violations([wkTool('draft_deal_link', false, ['payout_note'])], ['draft_deal_link'], ['payout_note']))->toBe([]);
});

it('keeps the registry as the reviewed list', function () {
    McpRegistry::clear();
    McpRegistry::register('demo-server', 'X\\Server', ['a_tool']);

    expect(McpRegistry::servers())->toBe(['demo-server' => ['class' => 'X\\Server', 'tools' => ['a_tool']]]);
    McpRegistry::clear();
});

it('mcp_calls is append-only: an UPDATE and a DELETE raise', function () {
    $ws = LedgerSeed::workspace();
    $id = DB::table('mcp_calls')->insertGetId(['workspace_id' => $ws, 'origin' => 'mcp', 'server' => 's', 'kind' => 'tool', 'name' => 'x', 'outcome' => 'ok']);

    expect(fn () => DB::table('mcp_calls')->where('id', $id)->update(['outcome' => 'error']))->toThrow(\Illuminate\Database\QueryException::class, 'append-only');
    expect(fn () => DB::table('mcp_calls')->where('id', $id)->delete())->toThrow(\Illuminate\Database\QueryException::class, 'append-only');
    expect(fn () => DB::table('mcp_calls')->insert(['workspace_id' => $ws, 'origin' => 'web', 'server' => 's', 'kind' => 'tool', 'name' => 'x', 'outcome' => 'ok']))->toThrow(\Illuminate\Database\QueryException::class);
});

it('every server in McpRegistry registers exactly its reviewed tools and passes every rule', function () {
    expect(McpRegistry::servers())->toHaveKey('warden');

    foreach (McpRegistry::servers() as $name => $entry) {
        expect(RegisteredToolsCheck::violations($entry['class']::describeTools(), $entry['tools']))->toBe([], $name);
    }
});
