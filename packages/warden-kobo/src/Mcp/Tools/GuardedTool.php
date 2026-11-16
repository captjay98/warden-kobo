<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Throwable;
use WardenKobo\Mcp\Audit\McpAudit;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Context\ToolContextFactory;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Input\InvalidToolInputException;
use WardenKobo\Mcp\Input\StrictInput;
use WardenKobo\Mcp\Input\UnknownFieldException;

/**
 * Base of every product tool (design 19.2, 19.4). handle() is final: it builds the context and calls invoke().
 * invoke() is the single entry shared by the MCP transport and the in-app agent: strict input first, then run().
 */
abstract class GuardedTool extends Tool
{
    /** @return array<string, Field> */
    abstract public function fields(): array;

    /** @param array<string, mixed> $input validated input; naira fields are integer kobo */
    abstract protected function run(ToolContext $context, array $input): ToolResult;

    /** Whether the context carries a DraftGateway. Decided by the kind (ReadTool or DraftTool). */
    abstract protected function offersDraftGateway(): bool;

    final public function handle(Request $request): Response|ResponseFactory
    {
        $context = app(ToolContextFactory::class)->make($request);

        return $this->invoke($context, $request->all())->toResponse();
    }

    /**
     * The single entry for MCP and the in-app agent. Every call, refused or crashed included, leaves one audit row,
     * written in a finally (design 19.6).
     *
     * @param array<string, mixed> $arguments
     */
    final public function invoke(ToolContext $context, array $arguments): ToolResult
    {
        $started = hrtime(true);
        $result = null;
        $outcome = 'error';
        $errorCode = null;

        try {
            try {
                $input = StrictInput::validate($this->fields(), $arguments);
            } catch (UnknownFieldException|InvalidToolInputException $e) {
                $outcome = 'refused';
                $errorCode = 'invalid_input';

                return $result = ToolResult::error($e->getMessage());
            }

            $context = $this->offersDraftGateway() ? $context : $context->withoutGateway();
            $result = $this->run($context, $input);
            $outcome = $result->isError ? 'refused' : 'ok';

            return $result;
        } catch (Throwable $e) {
            $errorCode = (new \ReflectionClass($e))->getShortName();

            throw $e;
        } finally {
            McpAudit::record(
                $context, 'tool', $this->name(), $arguments,
                $result === null ? null : ($result->isError ? ['error' => $result->message] : $result->data),
                $outcome, $errorCode, intdiv(hrtime(true) - $started, 1_000_000),
            );
        }
    }

    /** @return array<string, mixed> */
    public function schema(JsonSchema $schema): array
    {
        $properties = [];

        foreach ($this->fields() as $name => $field) {
            $type = match ($field->type) {
                Field::INTEGER => $schema->integer()->min($field->min)->max($field->max),
                Field::ENUM => $schema->string()->enum($field->options),
                Field::TEXT => $schema->string()->max($field->max),
                Field::OBJECTS => $schema->array()->items($schema->object(array_map(fn (array $range) => $schema->integer()->min($range[0])->max($range[1])->required(), $field->shape))->withoutAdditionalProperties())->min($field->min)->max($field->max),
                default => $schema->string(),
            };
            $type = $type->description($field->description);
            $properties[$name] = $field->required ? $type->required() : $type;
        }

        return $properties;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $array = parent::toArray();
        $array['inputSchema']['additionalProperties'] = false;

        return $array;
    }
}
