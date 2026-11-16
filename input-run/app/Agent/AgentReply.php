<?php

declare(strict_types=1);

namespace App\Agent;

/** What the farmer sees: the agent's words, the tool steps it took, and the draft it made if any. */
final class AgentReply
{
    /** @param list<array{tool: string, arguments: array<string, mixed>, result: string}> $steps */
    public function __construct(public readonly string $text, public readonly array $steps, public readonly ?string $draftRef) {}
}
