<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use WardenKobo\Mcp\Audit\Redactor;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Tests\Support\Mcp\CanaryTool;

// 9B.7 (R20.8, R20.16, R7.4, design 19.6): one audit row per call, written in a finally; redaction; canaries never leak.

uses(DatabaseMigrations::class);

const WK_CANARY_RELEASE = '4813';
const WK_CANARY_REJECT = '0275';
const WK_CANARY_BEARER = '7|sEcReTbEaReRtOkEnVaLuE1234567890';
const WK_CANARY_LINK = 'https://app.test/d/AbCdEfGhIjKlMnOpQrStUvWxYz0123456789';

function wkAuditContext(int $ws): ToolContext
{
    return new ToolContext($ws, 1, 9, 'mcp:test', DraftOrigin::Mcp, 'Judge <script>AI</script>', null);
}

it('redacts secret-named keys, cuts deal links to their last 4 characters and truncates to 4 KB', function () {
    $out = Redactor::redact([
        'release_code' => '4813', 'nested' => ['Authorization' => 'Bearer x', 'api_token' => 't', 'pin' => '1', 'password' => 'p', 'client_secret' => 's'],
        'link' => WK_CANARY_LINK, 'ok' => 'plain', 'n' => 5,
    ]);

    expect($out['release_code'])->toBe('[redacted]')->and($out['nested'])->each->toBe('[redacted]')
        ->and($out['link'])->toBe('https://app.test/d/…6789')->and($out['ok'])->toBe('plain')->and($out['n'])->toBe(5);
    $big = Redactor::forStorage(['text' => str_repeat('a', 10_000)]);
    expect(strlen(json_encode($big)))->toBeLessThanOrEqual(4096 + 64)->and($big['_truncated'] ?? false)->toBeTrue();
});

it('writes one row for a successful call with the client label and origin', function () {
    $ws = LedgerSeed::workspace();
    CanaryTool::$leak = [];

    (new CanaryTool())->invoke(wkAuditContext($ws), ['note' => 'hello']);

    $row = DB::table('mcp_calls')->first();
    expect($row->outcome)->toBe('ok')->and($row->name)->toBe('canary')->and($row->kind)->toBe('tool')->and($row->origin)->toBe('mcp')
        ->and($row->client_label)->toBe('Judge <script>AI</script>')->and((int) $row->token_id)->toBe(9)->and((int) $row->workspace_id)->toBe($ws);
});

it('writes a row for a refused call (unknown field) and for a crashed call', function () {
    $ws = LedgerSeed::workspace();

    (new CanaryTool())->invoke(wkAuditContext($ws), ['payout_account' => 'x']);
    expect(fn () => (new CanaryTool())->invoke(wkAuditContext($ws), ['crash' => 'yes']))->toThrow(RuntimeException::class);

    expect(DB::table('mcp_calls')->orderBy('id')->pluck('outcome')->all())->toBe(['refused', 'error'])
        ->and(DB::table('mcp_calls')->orderBy('id')->pluck('error_code')->all())->toBe(['invalid_input', 'RuntimeException']);
});

it('canaries in arguments and in a tool result never reach an audit row or the log', function () {
    $ws = LedgerSeed::workspace();
    $logged = [];
    Log::listen(function ($e) use (&$logged) {
        $logged[] = $e->message.json_encode($e->context);
    });
    CanaryTool::$leak = ['reject_code' => WK_CANARY_REJECT, 'token' => WK_CANARY_BEARER, 'link' => WK_CANARY_LINK, 'free_text' => 'release code is fine to mention'];

    (new CanaryTool())->invoke(wkAuditContext($ws), ['note' => 'see '.WK_CANARY_LINK, 'release_code' => WK_CANARY_RELEASE]);
    (new CanaryTool())->invoke(wkAuditContext($ws), ['note' => 'x', 'token' => WK_CANARY_BEARER]);

    $rows = json_encode(DB::table('mcp_calls')->get()->all());
    foreach ([WK_CANARY_RELEASE, WK_CANARY_REJECT, 'sEcReTbEaReR', 'AbCdEfGhIjKlMnOpQrStUvWxYz012345'] as $canary) {
        expect($rows)->not->toContain($canary)->and(implode("\n", $logged))->not->toContain($canary);
    }
    expect(DB::table('mcp_calls')->count())->toBe(2);
});

it('cuts an order link (/o/) to its last 4 characters like a deal link', function () {
    $out = Redactor::redact(['link' => 'https://app.test/o/AbCdEfGhIjKlMnOpQrStUvWxYz0123456789']);

    expect($out['link'])->toBe('https://app.test/o/…6789');
});
