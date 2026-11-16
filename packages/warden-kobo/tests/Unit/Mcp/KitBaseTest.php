<?php

declare(strict_types=1);

use Laravel\Mcp\Request;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Context\ToolContextFactory;
use WardenKobo\Mcp\DraftGateway;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Input\JsonNaira;
use WardenKobo\Mcp\Input\StrictInput;
use WardenKobo\Mcp\Input\UnknownFieldException;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Money\InvalidNairaInputException;
use WardenKobo\Tests\TestCase;
use WardenKobo\Warden\Draft;

uses(TestCase::class, \Illuminate\Foundation\Testing\DatabaseMigrations::class);

final class KitCalls
{
    public static int $runs = 0;

    public static ?DraftGateway $seenGateway = null;
}

final class KitReadTool extends ReadTool
{
    public function fields(): array
    {
        return ['item' => Field::text('Item name.', 20), 'amount_naira' => Field::naira('Amount.', false)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        KitCalls::$runs++;
        KitCalls::$seenGateway = $context->gateway();

        return ToolResult::ok($input);
    }
}

final class KitDraftTool extends DraftTool
{
    public function fields(): array
    {
        return ['item' => Field::text('Item name.', 20)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        KitCalls::$seenGateway = $context->gateway();

        return ToolResult::ok($input);
    }
}

function kitGateway(): DraftGateway
{
    return new class implements DraftGateway
    {
        public function draft(array $input, DraftOrigin $origin, ?string $ref = null): Draft
        {
            throw new LogicException('not used');
        }

        public function preview(array $input): array
        {
            return [];
        }

        public function cancel(Draft $draft, DraftOrigin $origin, ?string $replacedByRef = null): void {}
    };
}

function kitContext(?DraftGateway $gateway = null): ToolContext
{
    // Every invoke() writes an audit row (9B.7), so the context needs a real workspace.
    $ws = \Illuminate\Support\Facades\DB::table('workspaces')->value('id') ?? \WardenKobo\Tests\Support\LedgerSeed::workspace();

    return new ToolContext((int) $ws, null, null, 'mcp:test', DraftOrigin::Mcp, 'test client', $gateway);
}

beforeEach(function () {
    KitCalls::$runs = 0;
    KitCalls::$seenGateway = null;
});

it('refuses an extra field by name before any collaborator is called', function () {
    $result = (new KitReadTool)->invoke(kitContext(), ['item' => 'x', 'payout_target' => 'y']);

    expect($result->isError)->toBeTrue()
        ->and($result->message)->toContain("Unknown field 'payout_target'")
        ->and(KitCalls::$runs)->toBe(0);
});

it('names the field in the exception and lists what the tool takes', function () {
    expect(fn () => StrictInput::validate((new KitReadTool)->fields(), ['nope' => 1]))
        ->toThrow(UnknownFieldException::class, 'This tool takes: item, amount_naira');
});

it('refuses a JSON float and says to send it as text', function () {
    expect(fn () => JsonNaira::parse(147750.5))
        ->toThrow(InvalidNairaInputException::class, 'Send naira amounts as text');
    expect(fn () => JsonNaira::parse(null))->toThrow(InvalidNairaInputException::class);
    expect(fn () => JsonNaira::parse(true))->toThrow(InvalidNairaInputException::class);
});

it('accepts an integer as whole naira and a string as naira text', function () {
    expect(JsonNaira::parse(147750))->toBe(14_775_000)
        ->and(JsonNaira::parse('147750.50'))->toBe(14_775_050);
});

it('refuses 1e5, -5 and a 16-digit amount', function (string $text) {
    expect(fn () => JsonNaira::parse($text))->toThrow(InvalidNairaInputException::class);
})->with(['exponent' => '1e5', 'negative' => '-5', 'sixteen digits' => '1234567890123456']);

it('reaches run() with validated input and kobo for naira', function () {
    $result = (new KitReadTool)->invoke(kitContext(), ['item' => '  rice  ', 'amount_naira' => '1,000']);

    expect($result->isError)->toBeFalse()
        ->and($result->data)->toBe(['item' => 'rice', 'amount_naira' => 100_000])
        ->and(KitCalls::$runs)->toBe(1);
});

it('gives a read tool no DraftGateway even when the caller supplied one', function () {
    (new KitReadTool)->invoke(kitContext(kitGateway()), ['item' => 'x']);

    expect(KitCalls::$seenGateway)->toBeNull();
});

it('gives a draft tool the DraftGateway', function () {
    (new KitDraftTool)->invoke(kitContext(kitGateway()), ['item' => 'x']);

    expect(KitCalls::$seenGateway)->toBeInstanceOf(DraftGateway::class);
});

it('advertises additionalProperties false and the declared properties', function () {
    $schema = (new KitReadTool)->toArray()['inputSchema'];

    expect($schema['additionalProperties'])->toBeFalse()
        ->and(array_keys($schema['properties']))->toBe(['item', 'amount_naira'])
        ->and($schema['required'])->toBe(['item']);
});

it('advertises annotations by kind', function () {
    $read = (new KitReadTool)->toArray()['annotations'];
    $draft = (new KitDraftTool)->toArray()['annotations'];

    expect($read['readOnlyHint'])->toBeTrue()
        ->and($draft['readOnlyHint'])->toBeFalse()
        ->and($draft['destructiveHint'])->toBeFalse()
        ->and($draft['openWorldHint'])->toBeFalse();
});

it('gives the same result through handle() and invoke()', function () {
    app()->bind(ToolContextFactory::class, fn () => new class implements ToolContextFactory
    {
        public function make(Request $request): ToolContext
        {
            return kitContext();
        }
    });
    $args = ['item' => 'rice', 'amount_naira' => '2500'];

    $viaInvoke = (new KitReadTool)->invoke(kitContext(), $args)->toResponse();
    $viaHandle = (new KitReadTool)->handle(new Request($args));
    $bad = (new KitReadTool)->handle(new Request(['extra' => 1]));

    expect((string) $viaHandle->content())->toBe((string) $viaInvoke->content())
        ->and($bad->isError())->toBeTrue();
});

it('refuses bad types, sizes and refs', function () {
    $fields = ['n' => Field::integer('n', 1, 10), 'r' => Field::ref('r'), 't' => Field::text('t', 5)];

    foreach ([['n' => 11, 'r' => '0123456789AB', 't' => 'a'], ['n' => 1, 'r' => 'short', 't' => 'a'], ['n' => 1, 'r' => '0123456789AB', 't' => 'toolong']] as $args) {
        expect(fn () => StrictInput::validate($fields, $args))
            ->toThrow(WardenKobo\Mcp\Input\InvalidToolInputException::class);
    }
});

it('forApp builds the in-app agent context: origin app_agent, a gateway, no token', function () {
    $ws = \WardenKobo\Tests\Support\LedgerSeed::workspace();

    $ctx = \WardenKobo\Mcp\Context\ToolContext::forApp($ws, 7, 'Buying agent');

    expect($ctx->origin)->toBe(DraftOrigin::AppAgent)->and($ctx->workspaceId)->toBe($ws)->and($ctx->userId)->toBe(7)->and($ctx->tokenId)->toBeNull()
        ->and($ctx->gateway())->not->toBeNull()->and($ctx->clientLabel)->toBe('Buying agent');
});
