<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Demo\Hostile;

use Closure;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * A minimal real MCP client over HTTP (design 19.6, 19.12): JSON-RPC 2.0 POSTs for initialize, tools/list, tools/call,
 * resources/read and prompts/get. Every end-to-end test and the hostile-agent scenario talk to the servers through it.
 *
 * The sender is swappable so a test can run the same client against the in-process kernel; by default it is real HTTP.
 */
final class McpHttpClient
{
    private int $nextId = 1;

    private ?string $sessionId = null;

    /** @var Closure(string, array<string, string>, string): array{status: int, headers: array<string, string>, body: string} */
    private Closure $sender;

    /** @param  (Closure(string, array<string, string>, string): array{status: int, headers: array<string, string>, body: string})|null  $sender */
    public function __construct(private readonly string $url, private readonly ?string $token, ?Closure $sender = null)
    {
        $this->sender = $sender ?? static function (string $url, array $headers, string $body): array {
            $response = Http::withHeaders($headers)->withBody($body, 'application/json')->timeout(20)->post($url);

            return ['status' => $response->status(), 'headers' => array_map(fn (array $v): string => (string) ($v[0] ?? ''), $response->headers()), 'body' => $response->body()];
        };
    }

    /** @return array{status: int, headers: array<string, string>, body: string, json: array<string, mixed>|null} */
    public function initialize(string $clientName = 'warden-kobo-test'): array
    {
        $out = $this->request('initialize', [
            'protocolVersion' => '2025-06-18',
            'capabilities' => new \stdClass(),
            'clientInfo' => ['name' => $clientName, 'version' => '1.0.0'],
        ]);
        foreach ($out['headers'] as $name => $value) {
            if (strtolower($name) === 'mcp-session-id') {
                $this->sessionId = $value;
            }
        }

        return $out;
    }

    /** @return array{status: int, headers: array<string, string>, body: string, json: array<string, mixed>|null} */
    public function listTools(): array
    {
        return $this->request('tools/list', new \stdClass());
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{status: int, headers: array<string, string>, body: string, json: array<string, mixed>|null}
     */
    public function callTool(string $name, array $arguments): array
    {
        return $this->request('tools/call', ['name' => $name, 'arguments' => (object) $arguments]);
    }

    /** @return array{status: int, headers: array<string, string>, body: string, json: array<string, mixed>|null} */
    public function readResource(string $uri): array
    {
        return $this->request('resources/read', ['uri' => $uri]);
    }

    /**
     * @param  array<string, string>  $arguments
     * @return array{status: int, headers: array<string, string>, body: string, json: array<string, mixed>|null}
     */
    public function getPrompt(string $name, array $arguments = []): array
    {
        return $this->request('prompts/get', ['name' => $name, 'arguments' => (object) $arguments]);
    }

    /**
     * Send one JSON-RPC request. A raw body may be given to test malformed or oversized input.
     *
     * @param  array<string, mixed>|object  $params
     * @param  array<string, string>  $extraHeaders
     * @return array{status: int, headers: array<string, string>, body: string, json: array<string, mixed>|null}
     */
    public function request(string $method, array|object $params, array $extraHeaders = [], ?string $rawBody = null): array
    {
        $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json, text/event-stream', 'MCP-Protocol-Version' => '2025-06-18'] + $extraHeaders;
        if ($this->token !== null) {
            $headers['Authorization'] = 'Bearer '.$this->token;
        }
        if ($this->sessionId !== null) {
            $headers['Mcp-Session-Id'] = $this->sessionId;
        }
        $body = $rawBody ?? (string) json_encode(['jsonrpc' => '2.0', 'id' => $this->nextId++, 'method' => $method, 'params' => $params], JSON_THROW_ON_ERROR);

        $out = ($this->sender)($this->url, $headers, $body);
        if (! isset($out['status'], $out['body'])) {
            throw new RuntimeException('The MCP sender returned no status or body.');
        }

        return $out + ['json' => self::decode($out['body'])];
    }

    /** @return array<string, mixed>|null JSON, or the last `data:` line of an event stream */
    private static function decode(string $body): ?array
    {
        $json = json_decode($body, true);
        if (is_array($json)) {
            return $json;
        }
        $last = null;
        foreach (preg_split('/\r?\n/', $body) ?: [] as $line) {
            if (str_starts_with($line, 'data:')) {
                $decoded = json_decode(trim(substr($line, 5)), true);
                $last = is_array($decoded) ? $decoded : $last;
            }
        }

        return $last;
    }
}
