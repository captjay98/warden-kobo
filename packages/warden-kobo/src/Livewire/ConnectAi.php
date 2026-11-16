<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\View\View;
use Livewire\Component;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;

/**
 * "Connect your own AI" (design 19.13, R20.20): name a connection, generate or regenerate its token, copy a ready snippet.
 * The plain token goes to the browser in one event and into an in-memory Alpine store; it is never a Livewire property, so it is
 * not in the snapshot and no re-render or poll can send it again. The snippets read the token from the WK_MCP_TOKEN variable.
 */
final class ConnectAi extends Component
{
    use \WardenKobo\Workspace\RequiresJudgeMode;

    public string $name = 'My AI';

    public ?string $expires = null;

    public function generate(): void
    {
        $this->issue(false);
    }

    public function regenerate(): void
    {
        $this->issue(true);
    }

    public function render(): View
    {
        $cfg = (array) config('warden-kobo.connect');
        $url = url((string) ($cfg['path'] ?? '/mcp'));
        $server = (string) ($cfg['server'] ?? 'warden');

        return view('wk::livewire.connect-ai', [
            'url' => $url,
            'server' => $server,
            'note' => (string) ($cfg['note'] ?? ''),
            'kiro' => json_encode(['mcpServers' => [$server => ['url' => $url, 'headers' => ['Authorization' => 'Bearer ${WK_MCP_TOKEN}']]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'claude' => 'claude mcp add --transport http '.$server.' '.$url.' --header "Authorization: Bearer $WK_MCP_TOKEN"',
            'generic' => "curl -s {$url} \\\n  -H \"Authorization: Bearer \$WK_MCP_TOKEN\" \\\n  -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \\\n  -d '{\"jsonrpc\":\"2.0\",\"id\":1,\"method\":\"tools/list\"}'",
        ]);
    }

    private function issue(bool $replace): void
    {
        // The app's own user class may not carry tokens; the package's WkUser reads the same row.
        $user = WkUser::query()->findOrFail(auth()->id());
        $cfg = (array) config('warden-kobo.connect');
        $ability = (string) ($cfg['ability'] ?? '');
        $result = $replace ? ConnectionTokens::regenerate($user, $this->name, $ability) : ConnectionTokens::issue($user, $this->name, $ability);
        $this->expires = $result['expires_at']->toIso8601String();
        $this->dispatch('wk-token-issued', token: $result['plain']);
    }
}
