<?php

declare(strict_types=1);

use WardenKobo\Tests\Support\SourceScan;

// 16.10 (R22.2, R23.5, design 20.1, 20.13): apps own words and screens; the package owns accounts, parties, grants, invites and the inbox.

const WK_PARTY_LOGIC_PATTERN = '/\bclass\s+\w*(?:Party|Parties|Grant|Invite|Inbox|SignIn)\w*\b|[\'"](?:deal_parties|wk_party_log|wk_grants|wk_invites|wk_carrier_links|wk_payout_accounts|wk_phone_codes)[\'"]/';

/** A direct call to the engine for a person, which only PartyGate may make. */
const WK_DIRECT_ENGINE_PATTERN = '/(?:\bescrow\(\)\s*->|\bEscrow\s*::|\bwarden\(\)\s*->)\s*(?:apply|approve|cancelDraft)\s*\(/';

/** A role read from the request: the role is decided by PartyGate, never by the client (R22.2). */
const WK_ROLE_FROM_REQUEST_PATTERN = '/(?:request\(\)|\$request)\s*->\s*(?:input|get|query|post|string|header)\s*\(\s*[\'"](?:role|actor_role|actor|x-role)[\'"]|request\(\s*[\'"](?:role|actor_role|actor)[\'"]/i';

/**
 * Files that still call the engine directly, until every action goes through PartyGate (17.1 emptied WaybillSafe's, 18.1 InputRun's, so it is now empty). This is a ratchet:
 * a new file may not be added, and an entry that no longer calls the engine must be removed.
 */
const WK_DIRECT_ENGINE_BASELINE = [];

$appCode = function (): array {
    $root = dirname(__DIR__, 4);
    $files = [];
    foreach (['waybill-safe', 'input-run'] as $app) {
        $files = array_merge($files, SourceScan::files($root.'/'.$app.'/app', ['php']), SourceScan::files($root.'/'.$app.'/routes', ['php']));
    }

    return array_map(fn (string $f): string => ltrim(substr($f, strlen($root)), '/'), $files);
};

it('has no sign-in, party, grant, invite or inbox logic, and no party table access, in either app', function () use ($appCode) {
    $root = dirname(__DIR__, 4);
    $hits = [];
    foreach ($appCode() as $rel) {
        if (preg_match(WK_PARTY_LOGIC_PATTERN, (string) file_get_contents($root.'/'.$rel), $m) === 1) {
            $hits[] = $rel.': '.$m[0];
        }
    }

    expect($hits)->toBe([]);
});

it('catches an app that defines its own party logic (scanner self-check)', function (string $code) {
    expect(preg_match(WK_PARTY_LOGIC_PATTERN, $code))->toBe(1);
})->with([
    'party class' => ['<?php final class DealPartyService {}'],
    'grant class' => ['<?php class GrantManager {}'],
    'invite class' => ['<?php class InviteController {}'],
    'inbox class' => ['<?php class InboxStore {}'],
    'sign-in class' => ['<?php class MemberSignInForm {}'],
    'party table' => ['<?php DB::table(\'deal_parties\')->insert([]);'],
    'grant table' => ['<?php DB::table("wk_grants")->get();'],
]);

it('lets no app file call Escrow::apply, Warden::approve or Warden::cancelDraft, beyond the shrinking baseline', function () use ($appCode) {
    $root = dirname(__DIR__, 4);
    $calling = array_values(array_filter($appCode(), fn (string $rel): bool => preg_match(WK_DIRECT_ENGINE_PATTERN, (string) file_get_contents($root.'/'.$rel)) === 1));

    expect(array_values(array_diff($calling, WK_DIRECT_ENGINE_BASELINE)))->toBe([]);
});

it('keeps the baseline honest: an entry that no longer calls the engine must be removed', function () {
    $root = dirname(__DIR__, 4);
    $stale = array_values(array_filter(WK_DIRECT_ENGINE_BASELINE, fn (string $rel): bool => ! is_file($root.'/'.$rel) || preg_match(WK_DIRECT_ENGINE_PATTERN, (string) file_get_contents($root.'/'.$rel)) !== 1));

    expect($stale)->toBe([]);
});

it('catches a direct engine call (scanner self-check)', function (string $code) {
    expect(preg_match(WK_DIRECT_ENGINE_PATTERN, $code))->toBe(1);
})->with([
    'apply' => ['<?php $engine->escrow()->apply($id, $e, \'buyer\', "k");'],
    'static apply' => ['<?php Escrow::apply($id, $e, "r", "k");'],
    'approve' => ['<?php $engine->warden()->approve($d, $h, "a");'],
    'cancel' => ['<?php app(Engine::class)->warden()->cancelDraft($d, "r", "k");'],
]);

it('lets no app file read a role from the request', function () use ($appCode) {
    $root = dirname(__DIR__, 4);
    $hits = [];
    foreach ($appCode() as $rel) {
        if (preg_match(WK_ROLE_FROM_REQUEST_PATTERN, (string) file_get_contents($root.'/'.$rel), $m) === 1) {
            $hits[] = $rel.': '.$m[0];
        }
    }

    expect($hits)->toBe([]);
});

it('catches a role read from the request (scanner self-check)', function (string $code) {
    expect(preg_match(WK_ROLE_FROM_REQUEST_PATTERN, $code))->toBe(1);
})->with([
    'input' => ['<?php $r = $request->input(\'role\');'],
    'helper' => ['<?php $r = request()->get("role");'],
    'short helper' => ['<?php $r = request(\'actor_role\');'],
    'header' => ['<?php $r = $request->header(\'X-Role\');'],
]);

// Desk access is managed by the owner artisan command, or by the one ops desk action (`/ops/people`, approved by the owner on
// 3 Dec 2026): an authenticated owner or resolver in their own workspace, never a plain member, never a Bearer or MCP token.
// The word scan keeps party vocabulary out of public route files; OpsPeopleTest proves who may use the desk action.
it('keeps party vocabulary out of the package route files; the only web door that changes desk access is the ops desk action behind the ops gate', function () {
    $routes = implode("\n", array_map('file_get_contents', SourceScan::files(dirname(__DIR__, 2).'/routes', ['php'])));
    expect($routes)->not->toMatch('/grant|invite|role/i');

    $ops = (string) file_get_contents(dirname(__DIR__, 2).'/routes/ops.php');
    expect($ops)->toContain('OpsAccessMiddleware::class')
        ->and(substr_count($ops, "[PeopleController::class, 'permit']"))->toBe(1)
        ->and(substr_count($ops, "[PeopleController::class, 'withdraw']"))->toBe(1);
});
