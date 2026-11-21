<?php

declare(strict_types=1);

use App\Livewire\AgentChat;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Orders;
use Tests\Support\ScriptedAgent;
use WardenKobo\Workspace\CurrentWorkspace;

// F1, F6 (R15.1, R15.5, R15.6): the chat page, and the plain "agent is off" state with no stand-in replies.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('inputrun.agent', ['api_key' => 'test-key', 'api_url' => 'https://models.test/v1', 'model' => 'm', 'per_workspace_per_hour' => 20, 'daily_ceiling' => 800]);
    RateLimiter::clear('agent:global');
});
afterEach(fn () => CurrentWorkspace::clear());

it('shows the request, the agent\'s steps and a link to the order it drafted', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $item = Orders::itemId();
    app()->instance(App\Agent\AgentClient::class, new ScriptedAgent([
        fn () => ['tool_calls' => [['id' => 'a', 'name' => 'search_catalog', 'arguments' => ['query' => 'layer feed']]]],
        fn () => ['tool_calls' => [['id' => 'b', 'name' => 'draft_order', 'arguments' => ['lines' => [['catalog_item_id' => $item, 'qty' => 10]], 'delivery_option' => 'standard']]]],
        fn () => ['content' => 'Drafted 10 bags from Kano Feed Mill for ₦187,000.'],
    ]));

    $c = Livewire::actingAs($judge)->test(AgentChat::class)->set('request', '10 bags of layer feed under ₦190,000')->call('send');

    $ref = DB::table('warden_drafts')->value('ref');
    $c->assertSee('10 bags of layer feed under ₦190,000')->assertSee('Searched the Sample Feed Mill Catalog')->assertSee('Drafted 10 bags from Kano Feed Mill for ₦187,000.')
        ->assertSee('Open the order')->assertSet('request', '');
    expect(DB::table('agent_messages')->count())->toBe(2)->and($ref)->not->toBeNull();
});

it('with no key it says so plainly, disables the form and shows nothing made up', function () {
    config()->set('inputrun.agent.api_key', '');
    $judge = Judge::make();

    $c = Livewire::actingAs($judge)->test(AgentChat::class);

    $c->assertSee('No AI model is available on this server, so the agent is off.')->assertSeeHtml('disabled');
    $c->set('request', 'hello')->call('send');
    expect(DB::table('agent_messages')->count())->toBe(0);
});

it('says the daily ceiling was reached and calls nothing', function () {
    config()->set('inputrun.agent.daily_ceiling', 1);
    RateLimiter::hit('agent:global', 86400); // today's one allowed request is already used
    $judge = Judge::make();
    Judge::enter($judge);

    $c = Livewire::actingAs($judge)->test(AgentChat::class)->set('request', 'hello')->call('send');

    $c->assertSee('daily limit')->assertDontSee('Searched');
    expect(DB::table('agent_messages')->count())->toBe(0);
});

it('C3: the chat shows the last few messages and "Show earlier messages" opens the rest', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $ws = (int) $judge->workspace_id;
    for ($i = 1; $i <= 10; $i++) {
        DB::table('agent_messages')->insert(['workspace_id' => $ws, 'user_id' => null, 'role' => $i % 2 ? 'user' : 'agent', 'body' => "message number {$i}", 'created_at' => now(), 'updated_at' => now()]);
    }

    $c = Livewire::actingAs($judge)->test(\App\Livewire\AgentChat::class);
    $c->assertSee('message number 10')->assertSee('message number 5')->assertDontSee('message number 4')->assertSee('Show earlier messages (4)');
    $c->call('showEarlier')->assertSee('message number 1')->assertDontSee('Show earlier messages');
});
