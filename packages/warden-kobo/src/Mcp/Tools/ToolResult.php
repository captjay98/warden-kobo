<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;

/** What a tool returns, independent of the transport. */
final class ToolResult
{
    /** @param array<string, mixed> $data */
    private function __construct(
        public readonly bool $isError,
        public readonly string $message,
        public readonly array $data,
    ) {}

    /** @param array<string, mixed> $data */
    public static function ok(array $data, string $message = ''): self
    {
        return new self(false, $message, $data);
    }

    public static function error(string $message): self
    {
        return new self(true, $message, []);
    }

    public function toResponse(): Response|ResponseFactory
    {
        if ($this->isError) {
            return Response::error($this->message);
        }

        return Response::json($this->data + ($this->message === '' ? [] : ['message' => $this->message]));
    }
}
