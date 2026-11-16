<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Resources;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;
use Throwable;
use WardenKobo\Mcp\Audit\McpAudit;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Context\ToolContextFactory;

/** Base of every product resource (design 19.6): read() is the only thing a subclass writes; every read leaves one audit row. */
abstract class GuardedResource extends Resource
{
    abstract protected function read(ToolContext $context): string;

    final public function handle(Request $request): Response
    {
        $context = app(ToolContextFactory::class)->make($request)->withoutGateway();
        $started = hrtime(true);
        $outcome = 'error';
        $errorCode = null;

        try {
            $text = $this->read($context);
            $outcome = 'ok';

            return Response::text($text);
        } catch (Throwable $e) {
            $errorCode = (new \ReflectionClass($e))->getShortName();

            throw $e;
        } finally {
            McpAudit::record($context, 'resource', $this->uri(), [], null, $outcome, $errorCode, intdiv(hrtime(true) - $started, 1_000_000));
        }
    }
}
