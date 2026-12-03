<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use WardenKobo\Ops\Http\OpsAccessMiddleware;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Ops\Queries\Kpis;
use WardenKobo\Ops\Queries\LedgerSummary;
use WardenKobo\Ops\Queries\LedgerTape;

final class LedgerController
{
    private const FILTERS = ['deal', 'kind', 'direction', 'operation', 'from', 'to'];

    public function index(Request $request, OpsRegistry $registry): View
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $f = $this->filters($request);
        $ready = Schema::hasTable('kobo_entries') && Schema::hasTable('kobo_accounts') && Schema::hasTable('kobo_postings') && Schema::hasTable('kobo_holds');

        return view('wk::ops.ledger', [
            'ops' => $c, 'registry' => $registry, 'profile' => $registry->profile(), 'active' => 'ledger', 'f' => $f, 'kinds' => LedgerTape::KINDS,
            'rows' => $ready ? LedgerTape::rows($c->workspaceId, $f) : [], 'summary' => $ready ? LedgerSummary::build($c->workspaceId) : null,
            'notes' => $ready ? [] : [Kpis::missing('kobo_entries')],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var OpsContext $c */
        $c = $request->attributes->get(OpsAccessMiddleware::ATTRIBUTE);
        $f = $this->filters($request);

        return response()->streamDownload(function () use ($c, $f): void {
            echo self::line(['at', 'posting', 'operation', 'account', 'direction', 'amount_minor', 'amount_naira']);
            foreach (LedgerTape::export($c->workspaceId, $f) as $row) {
                echo self::line(array_map(self::cell(...), $row));
            }
        }, 'ledger.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * One CSV line (RFC 4180): a field is quoted when it holds a comma, a quote or a line break. Written with echo, never a file write.
     *
     * @param  array<int, string|int>  $fields
     */
    private static function line(array $fields): string
    {
        $cells = array_map(static function (string|int $v): string {
            $t = (string) $v;

            return preg_match('/[",\r\n]/', $t) === 1 ? '"'.str_replace('"', '""', $t).'"' : $t;
        }, $fields);

        return implode(',', $cells)."\n";
    }

    /** A text cell that starts like a formula is quoted with a leading apostrophe; integers pass as they are. */
    private static function cell(mixed $value): string|int
    {
        if (is_int($value)) {
            return $value;
        }
        $text = (string) $value;

        return $text !== '' && strpbrk($text[0], "=+-@\t\r") !== false ? "'".$text : $text;
    }

    /** @return array<string, string> */
    private function filters(Request $request): array
    {
        $out = [];
        foreach (self::FILTERS as $k) {
            $v = $request->query($k, '');
            $out[$k] = is_string($v) ? mb_substr(trim($v), 0, 80) : '';
        }

        return $out;
    }
}
