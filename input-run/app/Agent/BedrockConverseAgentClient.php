<?php

declare(strict_types=1);

namespace App\Agent;

use Illuminate\Support\Facades\Log;
use stdClass;

/**
 * Amazon Nova 2 Lite on Amazon Bedrock through the Converse API (design 11). Chat-completions-style messages and function
 * tools in, `{content, tool_calls}` out, exactly what HttpAgentClient returns. Tool arguments are handed through as the model
 * sent them: the kit tools' strict input still refuses a JSON float for money (R20.5). Model text is untrusted data.
 */
final class BedrockConverseAgentClient implements AgentClient
{
    public const OFF = 'No AI model is available on this server, so the agent is off.';

    /** AWS error codes that mean "no model right now", not "your request was bad". */
    private const UNAVAILABLE = ['AccessDeniedException', 'ThrottlingException', 'ResourceNotFoundException', 'ModelNotReadyException', 'ServiceUnavailableException', 'ModelTimeoutException'];

    public function __construct(private readonly BedrockRuntime $runtime) {}

    public function complete(array $messages, array $tools): array
    {
        $model = (string) config('inputrun.agent.model');
        if ($model === '') {
            throw new AgentUnavailableException(self::OFF);
        }

        [$system, $converse] = $this->mapMessages($messages);
        $request = ['modelId' => $model, 'messages' => $converse];
        if ($system !== []) {
            $request['system'] = $system;
        }
        if ($tools !== []) {
            $request['toolConfig'] = ['tools' => array_map(fn (array $t): array => ['toolSpec' => [
                'name' => (string) $t['function']['name'],
                'description' => (string) ($t['function']['description'] ?? ''),
                'inputSchema' => ['json' => $t['function']['parameters'] ?? ['type' => 'object', 'properties' => new stdClass]],
            ]], $tools)];
        }

        try {
            $result = $this->runtime->converse($request);
        } catch (BedrockError $e) {
            if (in_array($e->awsCode, self::UNAVAILABLE, true)) {
                throw new AgentUnavailableException(self::OFF, 0, $e);
            }
            throw $e;
        }

        // The model, Region and AWS request id only: the evidence a live call happened. Never a message or a tool argument.
        Log::info('bedrock.converse', ['model' => $model, 'region' => (string) config('inputrun.agent.region'), 'request_id' => $result['@metadata']['headers']['x-amzn-requestid'] ?? null]);

        $text = [];
        $calls = [];
        foreach ((array) ($result['output']['message']['content'] ?? []) as $block) {
            if (isset($block['text'])) {
                $text[] = (string) $block['text'];
            } elseif (isset($block['toolUse'])) {
                $use = $block['toolUse'];
                $input = $use['input'] ?? [];
                $calls[] = ['id' => (string) ($use['toolUseId'] ?? ''), 'name' => (string) ($use['name'] ?? ''), 'arguments' => is_array($input) ? $input : []];
            }
        }

        return ['content' => $text === [] ? null : implode("\n", $text), 'tool_calls' => $calls];
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @return array{0: list<array{text: string}>, 1: list<array{role: string, content: list<array<string, mixed>>}>}
     */
    private function mapMessages(array $messages): array
    {
        $system = [];
        $out = [];
        $push = function (string $role, array $blocks) use (&$out): void {
            // Converse wants alternating roles: consecutive same-role turns (several tool results) become one turn.
            if ($out !== [] && $out[array_key_last($out)]['role'] === $role) {
                $out[array_key_last($out)]['content'] = [...$out[array_key_last($out)]['content'], ...$blocks];

                return;
            }
            $out[] = ['role' => $role, 'content' => $blocks];
        };

        foreach ($messages as $m) {
            $content = isset($m['content']) ? (string) $m['content'] : '';
            switch ($m['role'] ?? '') {
                case 'system':
                    $system[] = ['text' => $content];
                    break;
                case 'user':
                    $push('user', [['text' => $content]]);
                    break;
                case 'assistant':
                    $blocks = $content !== '' ? [['text' => $content]] : [];
                    foreach ((array) ($m['tool_calls'] ?? []) as $call) {
                        $args = $call['function']['arguments'] ?? '{}';
                        $input = is_array($args) ? $args : json_decode((string) $args, true);
                        $blocks[] = ['toolUse' => [
                            'toolUseId' => (string) $call['id'],
                            'name' => (string) $call['function']['name'],
                            // Converse needs a JSON object; an empty PHP array would encode as [].
                            'input' => is_array($input) && $input !== [] ? $input : new stdClass,
                        ]];
                    }
                    if ($blocks !== []) {
                        $push('assistant', $blocks);
                    }
                    break;
                case 'tool':
                    $push('user', [['toolResult' => ['toolUseId' => (string) $m['tool_call_id'], 'content' => [['text' => $content]]]]]);
                    break;
            }
        }

        return [$system, $out];
    }
}
