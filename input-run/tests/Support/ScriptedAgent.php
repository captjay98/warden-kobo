<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Agent\AgentClient;
use Closure;

/**
 * A model that follows a script: each turn is a closure that sees the conversation so far and returns either
 * ['tool_calls' => [[name, arguments]]] or ['content' => text]. It never reaches the network.
 */
final class ScriptedAgent implements AgentClient
{
    /** @var list<array{messages: list<array<string, mixed>>, tools: list<array<string, mixed>>}> */
    public array $calls = [];

    /** @param list<Closure(list<array<string, mixed>>): array<string, mixed>> $turns */
    public function __construct(private array $turns) {}

    public function complete(array $messages, array $tools): array
    {
        $this->calls[] = ['messages' => $messages, 'tools' => $tools];
        $turn = array_shift($this->turns) ?? fn () => ['content' => 'Done.'];

        return $turn($messages);
    }

    /** The text of the last tool result in a conversation. */
    public static function lastToolResult(array $messages): string
    {
        foreach (array_reverse($messages) as $m) {
            if (($m['role'] ?? '') === 'tool') {
                return (string) $m['content'];
            }
        }

        return '';
    }
}
