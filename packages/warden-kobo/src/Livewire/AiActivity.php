<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Mcp\Audit\Redactor;
use WardenKobo\Workspace\WorkspaceContext;

/**
 * "AI activity" (design 19.13, R20.20): the newest 50 calls that came in over MCP for this workspace, read from the
 * append-only `mcp_calls` table. The in-app agent's calls (origin app_agent) are not listed. Arguments are shown as one
 * redacted line; the outcome is an icon and a word, never colour alone (R19.11). Every value is escaped by Blade.
 */
final class AiActivity extends Component
{
    use \WardenKobo\Workspace\RequiresJudgeMode;

    public function mount(): void
    {
        $this->refresh();
    }

    /** Tells the drawer bar's badge how many calls arrived in the last minute; the rows themselves are read in render(). */
    public function refresh(): void
    {
        $this->dispatch('wk-ai-activity', recent: $this->recentCount());
    }

    private function recentCount(): int
    {
        $since = (new SystemClock())->now()->subMinute();

        return DB::table('mcp_calls')->where('workspace_id', WorkspaceContext::id())->where('origin', 'mcp')->where('created_at', '>=', $since)->count();
    }

    public function render(): View
    {
        $workspace = WorkspaceContext::id();
        $rows = DB::table('mcp_calls')->where('workspace_id', $workspace)->where('origin', 'mcp')->orderByDesc('id')->limit(50)->get();
        return view('wk::livewire.ai-activity', [
            'calls' => $rows->map(fn ($r): array => [
                'time' => CarbonImmutable::parse((string) $r->created_at)->utc()->format('H:i:s'),
                'client' => (string) ($r->client_label ?? ''),
                'tool' => (string) $r->name,
                'args' => self::summary(json_decode((string) $r->arguments, true)),
                'outcome' => (string) $r->outcome,
                'plain' => self::plain($r),
            ])->all(),
            'recent' => $this->recentCount(),
        ]);
    }

    /** One redacted line: "key: value, key: value", cut at 120 characters. */
    private static function summary(mixed $args): string
    {
        if (! is_array($args) || $args === []) {
            return '';
        }
        $parts = [];
        foreach (Redactor::redact($args) as $key => $value) {
            $parts[] = $key.': '.(is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE));
        }

        return mb_strimwidth(implode(', ', $parts), 0, 120, '…');
    }

    private static function plain(object $row): string
    {
        $result = json_decode((string) $row->result, true);
        $result = is_array($result) ? $result : [];
        if ($row->outcome !== 'ok') {
            return (string) ($result['error'] ?? 'The call was refused.');
        }

        return (string) ($result['message'] ?? 'Done.');
    }
}
