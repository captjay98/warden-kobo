<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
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

    /** @param array<string, mixed> $arguments */
    final public function invoke(ToolContext $context, array $arguments): ToolResult
    {
        try {
            $input = StrictInput::validate($this->fields(), $arguments);
        } catch (UnknownFieldException|InvalidToolInputException $e) {
            return ToolResult::error($e->getMessage());
        }

        $context = $this->offersDraftGateway() ? $context : $context->withoutGateway();

        return $this->run($context, $input);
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
