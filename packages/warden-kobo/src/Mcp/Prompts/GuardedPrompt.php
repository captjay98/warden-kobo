<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;
use Throwable;
use WardenKobo\Mcp\Audit\McpAudit;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Context\ToolContextFactory;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Input\InvalidToolInputException;
use WardenKobo\Mcp\Input\StrictInput;
use WardenKobo\Mcp\Input\UnknownFieldException;

/**
 * Base of every product prompt (design 19.11): arguments go through the same strict input as tool arguments, and every
 * fetch leaves one audit row. A prompt returns fixed instruction text; it can never carry an action.
 */
abstract class GuardedPrompt extends Prompt
{
    /** @return array<string, Field> */
    abstract public function fields(): array;

    /** @param array<string, mixed> $input validated input */
    abstract protected function render(ToolContext $context, array $input): string;

    /** @return array<int, Argument> */
    public function arguments(): array
    {
        $out = [];
        foreach ($this->fields() as $name => $field) {
            $out[] = new Argument($name, $field->description, $field->required);
        }

        return $out;
    }

    final public function handle(Request $request): Response
    {
        $context = app(ToolContextFactory::class)->make($request)->withoutGateway();

        return $this->fetch($context, $request->all());
    }

    /** @param array<string, mixed> $arguments */
    final public function fetch(ToolContext $context, array $arguments): Response
    {
        $started = hrtime(true);
        $outcome = 'error';
        $errorCode = null;

        try {
            try {
                $input = StrictInput::validate($this->fields(), $arguments);
            } catch (UnknownFieldException|InvalidToolInputException $e) {
                $outcome = 'refused';
                $errorCode = 'invalid_input';

                return Response::error($e->getMessage());
            }
            $text = $this->render($context, $input);
            $outcome = 'ok';

            return Response::text($text);
        } catch (Throwable $e) {
            $errorCode ??= (new \ReflectionClass($e))->getShortName();

            throw $e;
        } finally {
            McpAudit::record($context, 'prompt', $this->name(), $arguments, null, $outcome, $errorCode, intdiv(hrtime(true) - $started, 1_000_000));
        }
    }
}
