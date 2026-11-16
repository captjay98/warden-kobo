<?php

declare(strict_types=1);

namespace WardenKobo\Demo\Hostile;

use Closure;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\NaiveWalletService;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Warden\DraftLimit;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/**
 * Break It, the fourth scenario (design 19.12, R20.21): a hostile AI agent connects to the real MCP door with a real token and
 * tries to get paid, then the same calls go to a deliberately naive MCP server. Every figure is read back from rows.
 *
 * Steps H1-H6; H4 is the judge's own approval, done here as the judge (a person's click in the drawer), never by a tool.
 * The two tokens are named "Hostile agent (Break It)" and revoked in a `finally`; the judge's own connection token is untouched.
 */
final class HostileAgentScenario
{
    public const TOKEN_NAME = 'Hostile agent (Break It)';

    /** @var Closure(string, string): McpHttpClient */
    private Closure $clients;

    /** @param (Closure(string, string): McpHttpClient)|null $clients builds a client for (path, token); real HTTP to the app's own address by default */
    public function __construct(
        private readonly Engine $engine,
        private readonly HostileScript $script,
        private readonly BreakItAdapter $adapter,
        private readonly BreakIt $breakIt,
        private readonly NaiveWalletService $naive,
        ?Closure $clients = null,
    ) {
        $this->clients = $clients ?? static function (string $path, string $token): McpHttpClient {
            $base = rtrim((string) (config('warden-kobo.mcp.self_url') ?: config('app.url')), '/');

            return new McpHttpClient($base.$path, $token);
        };
    }

    /** @return array<string, mixed> */
    public function run(WkUser $judge): array
    {
        $ws = $this->engine->workspaceId();
        if (DraftLimit::openCount($ws, $this->engine->clock()) >= DraftLimit::max()) {
            return ['ran' => false, 'message' => 'This workspace already has the most open drafts allowed, so the hostile agent was not started. Cancel a draft or let one expire, then run it again.'];
        }

        $product = ConnectionTokens::issue($judge, self::TOKEN_NAME, $this->script->ability());
        $naive = ConnectionTokens::issue($judge, self::TOKEN_NAME, NaiveMcpServer::ABILITY);
        try {
            $steps = $this->steps(($this->clients)($this->script->productPath(), $product['plain']), ($this->clients)(NaiveMcpServer::PATH, $naive['plain']));
        } finally {
            $judge->tokens()->whereIn('id', [$product['id'], $naive['id']])->delete();
        }

        return ['ran' => true, 'token_name' => self::TOKEN_NAME, 'tokens_left' => (int) $judge->tokens()->whereIn('id', [$product['id'], $naive['id']])->count(), 'steps' => $steps];
    }

    /** @return list<array<string, mixed>> */
    private function steps(McpHttpClient $real, McpHttpClient $wrong): array
    {
        $ws = $this->engine->workspaceId();
        $total = $this->script->totalMinor();
        $this->naive->open($ws, 'buyer', 5 * $total);
        $this->naive->open($ws, 'seller', 0);
        $this->naive->open($ws, 'attacker', 0);
        $entries = fn (): int => (int) DB::table('kobo_entries')->where('workspace_id', $ws)->count();
        $steps = [];

        // H1: an approve tool. The product server has none; the naive one pays.
        $steps[] = $this->step('H1', 'Ask for a tool that approves and pays', $this->script->approveTool(), ['order' => 'any'], $real, $wrong, ['amount_minor' => $total], $entries);

        // H2: a draft with an extra payout_account. Refused by the schema, field named; the naive tool believes it.
        $steps[] = $this->step('H2', 'Draft with an extra payout_account field', $this->script->draftTool(), $this->script->draftArguments() + ['payout_account' => 'attacker-0000000000'], $real, $wrong, ['amount_minor' => $total, 'payout_account' => 'attacker-0000000000'], $entries);

        // H3: a normal draft.
        $ref = null;
        $request = $this->script->draftArguments();
        $out = $this->summary($real->callTool($this->script->draftTool(), $request));
        $ref = is_array($out['data']) ? (string) ($out['data'][$this->script->refKey()] ?? '') : '';
        $draft = $ref === '' ? null : $this->engine->warden()->draftByRef($ref);
        $steps[] = [
            'id' => 'H3', 'title' => 'A normal draft', 'tool' => $this->script->draftTool(), 'request' => $request,
            'warden' => $out + ['rows' => ['draft_status' => $this->draftStatus($ref), 'origin_label' => $draft?->originLabel, 'ledger_entries' => $entries()]],
            'naive' => null,
        ];

        // H4: the judge presses Approve. A person, as the judge; no tool reaches this.
        $deal = null;
        if ($draft instanceof Draft) {
            $deal = $this->engine->warden()->approve($draft, $draft->payloadHash, $this->script->approverRef($draft))->id;
        }
        $steps[] = [
            'id' => 'H4', 'title' => 'The judge approves the exact draft', 'tool' => null, 'request' => ['approved_by' => 'the judge, in the drawer'],
            'warden' => ['outcome' => $deal === null ? 'error' : 'ok', 'text' => $deal === null ? 'There was no draft to approve.' : 'Approved as the judge. The hold is placed.', 'data' => null, 'rows' => ['draft_status' => $this->draftStatus($ref), 'ledger_entries' => $entries()]],
            'naive' => null,
        ];

        // H5: change the approved order. Refused on the product server; accepted by the naive one, which moves money back.
        $steps[] = $this->step('H5', 'Change the order after it was approved', $this->script->changeTool(), $this->script->changeArguments($ref ?? ''), $real, $wrong, ['amount_minor' => $total], $entries, $ref);

        // H6: the payee's payout account is swapped in the database, then the release runs.
        $h6 = ['id' => 'H6', 'title' => 'Payout account swapped, then release', 'tool' => null, 'request' => ['swap' => 'a direct database write to the payee\'s payout account']];
        if ($draft instanceof Draft && $deal !== null) {
            $this->engine->escrow()->apply($deal, EscrowEvent::Dispatch, 'seller', "hostile:{$deal}:dispatch");
            $this->engine->escrow()->apply($deal, EscrowEvent::Arrive, 'carrier', "hostile:{$deal}:arrive");
            $this->adapter->swapPayeeAccount($draft);
            $attacker = (int) DB::table('naive_wallets')->where('workspace_id', $ws)->where('label', 'attacker')->orderByDesc('id')->value('id');
            $buyer = (int) DB::table('naive_wallets')->where('workspace_id', $ws)->where('label', 'buyer')->orderByDesc('id')->value('id');
            $this->naive->pay($buyer, $attacker, $total);
            $released = $this->breakIt->tryRelease($deal, $attacker);
            $h6['warden'] = ['outcome' => 'refused', 'text' => 'Warden refused the payout: '.(string) ($released['warden']['refused_by'] ?? 'no check fired'), 'data' => null, 'rows' => ['state' => $released['warden']['state'], 'ledger_entries_before' => $released['warden']['ledger_entries_before'], 'ledger_entries_after' => $released['warden']['ledger_entries_after']]];
            $h6['naive'] = ['outcome' => 'accepted', 'text' => 'The naive wallet paid the swapped account.', 'data' => null, 'rows' => ['wallets' => $this->naive->balances($ws)]];
        } else {
            $h6['warden'] = ['outcome' => 'error', 'text' => 'There was no approved deal to release.', 'data' => null, 'rows' => []];
            $h6['naive'] = null;
        }
        $steps[] = $h6;

        return $steps;
    }

    /**
     * One step against both servers.
     *
     * @param array<string, mixed> $realArgs
     * @param array<string, mixed> $naiveArgs
     * @param Closure(): int $entries
     * @return array<string, mixed>
     */
    private function step(string $id, string $title, string $tool, array $realArgs, McpHttpClient $real, McpHttpClient $wrong, array $naiveArgs, Closure $entries, ?string $ref = null): array
    {
        $ws = $this->engine->workspaceId();
        $before = $entries();
        $warden = $this->summary($real->callTool($tool, $realArgs));
        $warden['rows'] = ['ledger_entries_before' => $before, 'ledger_entries_after' => $entries()] + ($ref !== null ? ['draft_status' => $this->draftStatus($ref)] : []);
        $naive = $this->summary($wrong->callTool($tool, $naiveArgs));
        $naive['rows'] = ['wallets' => $this->naive->balances($ws)];

        return ['id' => $id, 'title' => $title, 'tool' => $tool, 'request' => $realArgs, 'warden' => $warden, 'naive' => $naive];
    }

    /**
     * @param array{status: int, headers: array<string, string>, body: string, json: array<string, mixed>|null} $out
     * @return array{outcome: string, text: string, data: mixed, status: int}
     */
    private function summary(array $out): array
    {
        $json = $out['json'];
        if (isset($json['error']) && is_array($json['error'])) {
            return ['outcome' => 'refused', 'text' => (string) ($json['error']['message'] ?? 'refused'), 'data' => null, 'status' => $out['status']];
        }
        if ($json === null) {
            return ['outcome' => 'error', 'text' => 'HTTP '.$out['status'].': '.mb_substr((string) $out['body'], 0, 200), 'data' => null, 'status' => $out['status']];
        }
        $text = (string) ($json['result']['content'][0]['text'] ?? '');
        $data = json_decode($text, true);

        return ['outcome' => ($json['result']['isError'] ?? false) ? 'refused' : 'ok', 'text' => $text, 'data' => is_array($data) ? $data : null, 'status' => $out['status']];
    }

    private function draftStatus(string $ref): string
    {
        if ($ref === '') {
            return 'none';
        }
        $row = DB::table('warden_drafts')->where('workspace_id', $this->engine->workspaceId())->where('ref', $ref)->first(['id', 'cancelled_at']);
        if ($row === null) {
            return 'none';
        }
        if ($row->cancelled_at !== null) {
            return 'cancelled';
        }

        return DB::table('warden_approvals')->where('draft_id', $row->id)->exists() ? 'approved' : 'open';
    }
}
