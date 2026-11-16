<?php

declare(strict_types=1);

namespace App\Agent;

/**
 * The model behind the in-app agent (design 11). The provider is chosen by configuration, not code. A reply is either
 * text (`content`) or tool calls (`tool_calls`: list of id, name, arguments). Everything it says is untrusted data.
 */
interface AgentClient
{
    /**
     * @param  list<array<string, mixed>>  $messages  chat-completions style: role, content, tool_calls, tool_call_id
     * @param  list<array<string, mixed>>  $tools  function definitions: type, function {name, description, parameters}
     * @return array{content?: ?string, tool_calls?: list<array{id: string, name: string, arguments: array<string, mixed>}>}
     */
    public function complete(array $messages, array $tools): array;
}
