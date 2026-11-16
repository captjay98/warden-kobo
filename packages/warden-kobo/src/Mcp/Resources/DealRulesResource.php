<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;

/** The deal rules as an MCP resource. Each app's server lists it with its own language namespace, sample and uri. */
class DealRulesResource extends Resource
{
    protected string $mimeType = 'text/markdown';

    protected string $description = 'How a deal moves, who acts, the deadlines and the payouts, generated from the engine.';

    /** @param array{item_minor: int, carrier_fee_minor: int, fee_bps: int} $sample */
    public function __construct(private readonly ?string $namespace = null, private readonly array $sample = ['item_minor' => 0, 'carrier_fee_minor' => 0, 'fee_bps' => 0], string $uri = 'wk://deal-rules')
    {
        $this->uri = $uri;
    }

    public function text(): string
    {
        return \WardenKobo\Queries\DealRules::build($this->sample, $this->namespace);
    }

    public function handle(Request $request): Response
    {
        return Response::text($this->text());
    }
}
