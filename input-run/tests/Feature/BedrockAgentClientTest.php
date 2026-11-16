<?php

declare(strict_types=1);

use App\Agent\AgentClient;
use App\Agent\AgentRunner;
use App\Agent\AgentUnavailableException;
use App\Agent\BedrockConverseAgentClient;
use App\Agent\BedrockError;
use App\Agent\BedrockRuntime;
use App\Agent\HttpAgentClient;
use App\Providers\AppServiceProvider;

// 11.6a (design 11, R15.1, R15.5, R15.6): the Bedrock Converse client behind the AgentClient seam, with a fake runtime.

final class FakeBedrock implements BedrockRuntime
{
    /** @var list<array<string, mixed>> */
    public array $calls = [];

    /** @param list<array<string, mixed>|Throwable> $replies */
    public function __construct(private array $replies) {}

    public function converse(array $request): array
    {
        $this->calls[] = $request;
        $reply = array_shift($this->replies) ?? throw new LogicException('No scripted reply left.');
        if ($reply instanceof Throwable) {
            throw $reply;
        }

        return $reply;
    }
}

function brToolUse(string $id, string $name, array $input): array
{
    return ['stopReason' => 'tool_use', 'output' => ['message' => ['role' => 'assistant', 'content' => [['toolUse' => ['toolUseId' => $id, 'name' => $name, 'input' => $input]]]]]];
}

function brText(string $text): array
{
    return ['stopReason' => 'end_turn', 'output' => ['message' => ['role' => 'assistant', 'content' => [['text' => $text]]]]];
}

function brTools(): array
{
    return [
        ['type' => 'function', 'function' => ['name' => 'search_catalog', 'description' => 'Search the Sample Feed Mill Catalog.', 'parameters' => ['type' => 'object', 'properties' => ['query' => ['type' => 'string']], 'additionalProperties' => false]]],
        ['type' => 'function', 'function' => ['name' => 'draft_order', 'description' => 'Draft an order.', 'parameters' => ['type' => 'object', 'properties' => ['lines' => ['type' => 'array'], 'budget' => ['type' => 'string']], 'additionalProperties' => false]]],
    ];
}

beforeEach(function () {
    config()->set('inputrun.agent.driver', 'bedrock');
    config()->set('inputrun.agent.model', 'us.amazon.nova-2-lite-v1:0');
    config()->set('inputrun.agent.region', 'us-east-1');
});

it('maps system, user, tool calls and tool results to Converse, and replies back in the AgentClient shape (the mock agent script)', function () {
    $fake = new FakeBedrock([
        brToolUse('tu-1', 'search_catalog', ['query' => 'layer feed']),
        brToolUse('tu-2', 'draft_order', ['lines' => [['catalog_item_id' => 7, 'qty' => 10]], 'budget' => '190000.00']),
        brText('I drafted 10 bags of layer feed.'),
    ]);
    $client = new BedrockConverseAgentClient($fake);
    $messages = [['role' => 'system', 'content' => 'You are the buying agent.'], ['role' => 'user', 'content' => '10 bags of layer feed']];

    $first = $client->complete($messages, brTools());
    expect($first)->toBe(['content' => null, 'tool_calls' => [['id' => 'tu-1', 'name' => 'search_catalog', 'arguments' => ['query' => 'layer feed']]]]);

    $first_call = $fake->calls[0];
    expect($first_call['modelId'])->toBe('us.amazon.nova-2-lite-v1:0')
        ->and($first_call['system'])->toBe([['text' => 'You are the buying agent.']])
        ->and($first_call['messages'])->toBe([['role' => 'user', 'content' => [['text' => '10 bags of layer feed']]]])
        ->and($first_call['toolConfig']['tools'][0]['toolSpec']['name'])->toBe('search_catalog')
        ->and($first_call['toolConfig']['tools'][0]['toolSpec']['description'])->toBe('Search the Sample Feed Mill Catalog.')
        ->and($first_call['toolConfig']['tools'][0]['toolSpec']['inputSchema'])->toBe(['json' => brTools()[0]['function']['parameters']]);

    $messages[] = ['role' => 'assistant', 'content' => null, 'tool_calls' => [['id' => 'tu-1', 'type' => 'function', 'function' => ['name' => 'search_catalog', 'arguments' => '{"query":"layer feed"}']]]];
    $messages[] = ['role' => 'tool', 'tool_call_id' => 'tu-1', 'content' => '{"items":[{"catalog_item_id":7}]}'];
    $second = $client->complete($messages, brTools());
    expect($second['tool_calls'][0])->toBe(['id' => 'tu-2', 'name' => 'draft_order', 'arguments' => ['lines' => [['catalog_item_id' => 7, 'qty' => 10]], 'budget' => '190000.00']]);

    // The assistant turn carries the toolUse with the same id, and the result goes back as a user toolResult with that id.
    expect($fake->calls[1]['messages'][1])->toBe(['role' => 'assistant', 'content' => [['toolUse' => ['toolUseId' => 'tu-1', 'name' => 'search_catalog', 'input' => ['query' => 'layer feed']]]]])
        ->and($fake->calls[1]['messages'][2])->toBe(['role' => 'user', 'content' => [['toolResult' => ['toolUseId' => 'tu-1', 'content' => [['text' => '{"items":[{"catalog_item_id":7}]}']]]]]]);

    $messages[] = ['role' => 'assistant', 'content' => null, 'tool_calls' => [['id' => 'tu-2', 'type' => 'function', 'function' => ['name' => 'draft_order', 'arguments' => '{}']]]];
    $messages[] = ['role' => 'tool', 'tool_call_id' => 'tu-2', 'content' => '{"order_total":"₦187,000"}'];
    $third = $client->complete($messages, brTools());
    expect($third)->toBe(['content' => 'I drafted 10 bags of layer feed.', 'tool_calls' => []]);
});

it('sends an empty tool input as an object and merges consecutive tool results into one user turn', function () {
    $fake = new FakeBedrock([brText('ok')]);
    $messages = [
        ['role' => 'system', 'content' => 's'], ['role' => 'user', 'content' => 'go'],
        ['role' => 'assistant', 'content' => 'Checking.', 'tool_calls' => [
            ['id' => 'a', 'type' => 'function', 'function' => ['name' => 'list_my_orders', 'arguments' => '{}']],
            ['id' => 'b', 'type' => 'function', 'function' => ['name' => 'get_order_status', 'arguments' => '{"order_ref":"x"}']],
        ]],
        ['role' => 'tool', 'tool_call_id' => 'a', 'content' => '[]'],
        ['role' => 'tool', 'tool_call_id' => 'b', 'content' => 'not found'],
    ];

    (new BedrockConverseAgentClient($fake))->complete($messages, brTools());

    $sent = $fake->calls[0]['messages'];
    expect($sent)->toHaveCount(3)
        ->and($sent[1]['content'][0])->toBe(['text' => 'Checking.'])
        ->and($sent[1]['content'][1]['toolUse']['input'])->toBeInstanceOf(stdClass::class)
        ->and($sent[2]['role'])->toBe('user')
        ->and(array_map(fn ($b) => $b['toolResult']['toolUseId'], $sent[2]['content']))->toBe(['a', 'b']);
});

it('answers with plain text and no tool calls', function () {
    $client = new BedrockConverseAgentClient(new FakeBedrock([brText('Kano Feed Mill has layer feed at ₦18,700 a bag.')]));

    expect($client->complete([['role' => 'user', 'content' => 'hi']], brTools()))->toBe(['content' => 'Kano Feed Mill has layer feed at ₦18,700 a bag.', 'tool_calls' => []]);
});

it('hands tool arguments through untouched: money stays text and nothing becomes a float', function () {
    $fake = new FakeBedrock([brToolUse('t', 'draft_order', ['budget' => '190000.00', 'lines' => [['qty' => 10]]])]);
    $reply = (new BedrockConverseAgentClient($fake))->complete([['role' => 'user', 'content' => 'x']], brTools());

    expect($reply['tool_calls'][0]['arguments']['budget'])->toBeString()->toBe('190000.00')
        ->and($reply['tool_calls'][0]['arguments']['lines'][0]['qty'])->toBeInt()
        ->and(json_encode($fake->calls[0]['toolConfig']))->toContain('"budget":{"type":"string"}');
});

it('turns denied access, throttling and a missing model into AgentUnavailableException', function (string $code) {
    $client = new BedrockConverseAgentClient(new FakeBedrock([new BedrockError('aws said no', $code)]));

    expect(fn () => $client->complete([['role' => 'user', 'content' => 'x']], brTools()))
        ->toThrow(AgentUnavailableException::class, 'No AI model is available on this server, so the agent is off.');
})->with(['AccessDeniedException', 'ThrottlingException', 'ResourceNotFoundException', 'ModelNotReadyException']);

it('does not hide other failures as "the agent is off"', function () {
    $client = new BedrockConverseAgentClient(new FakeBedrock([new BedrockError('bad request', 'ValidationException')]));

    expect(fn () => $client->complete([['role' => 'user', 'content' => 'x']], brTools()))->toThrow(BedrockError::class);
});

it('is unavailable without a model and calls nothing', function () {
    config()->set('inputrun.agent.model', '');
    $fake = new FakeBedrock([brText('never')]);

    expect(fn () => (new BedrockConverseAgentClient($fake))->complete([['role' => 'user', 'content' => 'x']], brTools()))
        ->toThrow(AgentUnavailableException::class, 'No AI model is available on this server, so the agent is off.');
    expect($fake->calls)->toBe([]);
});

it('reports the agent available on Bedrock when a model is set, with no API key', function () {
    config()->set('inputrun.agent.api_key', '');
    $runner = new AgentRunner(new FakeAgentClientStub);
    expect($runner->available())->toBeTrue();

    config()->set('inputrun.agent.model', '');
    expect($runner->available())->toBeFalse();
});

it('keeps the key rule for the http driver', function () {
    config()->set('inputrun.agent.driver', 'http');
    config()->set('inputrun.agent.api_key', '');
    expect((new AgentRunner(new FakeAgentClientStub))->available())->toBeFalse();
    config()->set('inputrun.agent.api_key', 'k');
    expect((new AgentRunner(new FakeAgentClientStub))->available())->toBeTrue();
});

it('binds the Bedrock client only when the driver is bedrock, and http otherwise', function () {
    $provider = new AppServiceProvider(app());

    config()->set('inputrun.agent.driver', 'http');
    $provider->bindAgentClient();
    expect(app(AgentClient::class))->toBeInstanceOf(HttpAgentClient::class);

    config()->set('inputrun.agent.driver', 'bedrock');
    app()->instance(BedrockRuntime::class, new FakeBedrock([]));
    $provider->bindAgentClient();
    expect(app(AgentClient::class))->toBeInstanceOf(BedrockConverseAgentClient::class);
});

it('defaults to the http driver', function () {
    // Read the file itself: beforeEach switches the live config to bedrock.
    $agent = (require config_path('inputrun.php'))['agent'];
    expect($agent['driver'])->toBe('http')->and($agent['region'])->toBe('us-east-1');
});

final class FakeAgentClientStub implements AgentClient
{
    public function complete(array $messages, array $tools): array
    {
        return ['content' => 'x', 'tool_calls' => []];
    }
}

it('logs the model, Region and AWS request id of each call, and nothing from the conversation (11.7 evidence)', function () {
    Illuminate\Support\Facades\Log::spy();
    $reply = brText('Secret farm plan: 10 bags.') + ['@metadata' => ['headers' => ['x-amzn-requestid' => 'req-1234']]];
    (new BedrockConverseAgentClient(new FakeBedrock([$reply])))->complete([['role' => 'user', 'content' => 'private words']], []);

    Illuminate\Support\Facades\Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context): bool => $message === 'bedrock.converse'
        && $context === ['model' => 'us.amazon.nova-2-lite-v1:0', 'region' => 'us-east-1', 'request_id' => 'req-1234'])->once();
});
