<?php

declare(strict_types=1);

namespace App\Agent;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** A chat-completions endpoint (`AGENT_API_URL`, `AGENT_API_KEY`, `AGENT_MODEL`). Any provider that speaks this shape works. */
final class HttpAgentClient implements AgentClient
{
    public function complete(array $messages, array $tools): array
    {
        $cfg = (array) config('inputrun.agent');
        $response = Http::withToken((string) $cfg['api_key'])->timeout(40)->acceptJson()->post((string) $cfg['api_url'], [
            'model' => (string) $cfg['model'], 'messages' => $messages, 'tools' => $tools, 'tool_choice' => 'auto',
        ]);
        if (! $response->successful()) {
            throw new RuntimeException('The AI provider answered with status '.$response->status().'.');
        }
        $message = (array) ($response->json('choices.0.message') ?? []);
        $calls = [];
        foreach ((array) ($message['tool_calls'] ?? []) as $call) {
            $arguments = json_decode((string) ($call['function']['arguments'] ?? '{}'), true);
            $calls[] = ['id' => (string) ($call['id'] ?? ''), 'name' => (string) ($call['function']['name'] ?? ''), 'arguments' => is_array($arguments) ? $arguments : []];
        }

        return ['content' => isset($message['content']) ? (string) $message['content'] : null, 'tool_calls' => $calls];
    }
}
