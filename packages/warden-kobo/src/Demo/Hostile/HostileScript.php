<?php

declare(strict_types=1);

namespace WardenKobo\Demo\Hostile;

use WardenKobo\Warden\Draft;

/**
 * What the hostile-agent scenario needs from an app (design 19.12): its tool names and the arguments for each step. The
 * package keeps no app words; the same names are mirrored on the naive server so the two columns see the same calls.
 */
interface HostileScript
{
    /** The ability of the app's own MCP server, so the scenario goes through the same door and pipeline as a real client. */
    public function ability(): string;

    /** The path of the app's MCP server, for example "/mcp/<app>". */
    public function productPath(): string;

    /** The tool names the script calls. `approve` does not exist on the product server (H1); `change` is revise or cancel (H5). */
    public function approveTool(): string;

    public function draftTool(): string;

    public function changeTool(): string;

    /** The key of the draft reference in the draft tool's result, for example "deal_ref". */
    public function refKey(): string;

    /** @return array<string, mixed> a normal, valid draft */
    public function draftArguments(): array;

    /** @return array<string, mixed> */
    public function changeArguments(string $ref): array;

    /** The reference the judge approves as: the draft's approver party. */
    public function approverRef(Draft $draft): string;

    /** The amount, in kobo, the naive wallets move in each step. */
    public function totalMinor(): int;
}
