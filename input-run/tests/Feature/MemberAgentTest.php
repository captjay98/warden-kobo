<?php

declare(strict_types=1);

use App\Livewire\AgentChat;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Support\Members;
use Tests\Support\ScriptedAgent;
use WardenKobo\Parties\Parties;
use WardenKobo\Workspace\CurrentWorkspace;

// 18.4 (R26.6, R22): the agent works for the signed-in farmer, and each member has an hourly AI limit of their own.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('inputrun.agent', ['api_key' => 'test-key', 'api_url' => 'https://models.test/v1', 'model' => 'm', 'per_workspace_per_hour' => 500, 'daily_ceiling' => 800]);
    RateLimiter::clear('agent:global');
});
afterEach(fn () => CurrentWorkspace::clear());

function irScript(int $item): ScriptedAgent
{
    return new ScriptedAgent([
        fn () => ['tool_calls' => [['id' => 'b', 'name' => 'draft_order', 'arguments' => ['lines' => [['catalog_item_id' => $item, 'qty' => 10]], 'delivery_option' => 'standard']]]],
        fn () => ['content' => 'Drafted 10 bags.'],
    ]);
}

it('drafts for the signed-in farmer through the chat, and links to their own order', function () {
    $team = Members::mill();
    $farmer = Members::farmer();
    app()->instance(App\Agent\AgentClient::class, irScript(Members::itemId()));

    Livewire::actingAs($farmer)->test(AgentChat::class)->set('request', '10 bags of layer feed')->call('send')->assertSee('Open the order');

    $draftId = (int) DB::table('warden_drafts')->value('id');
    expect(app(Parties::class)->holders($draftId))->toMatchArray(['approver' => $farmer->id, 'seller' => $team['mill']->id, 'carrier' => $team['driver']->id])
        ->and(DB::table('agent_messages')->where('user_id', $farmer->id)->count())->toBe(2);
});

it('limits each member\'s AI calls an hour on their own, not the workspace\'s', function () {
    Members::mill();
    $a = Members::farmer('Ada');
    $b = Members::farmer('Bola');
    config()->set('warden-kobo.members.max_ai_calls_per_hour', 2);
    RateLimiter::clear('member:ai:'.$a->id);
    RateLimiter::clear('member:ai:'.$b->id);
    app()->instance(App\Agent\AgentClient::class, new ScriptedAgent(array_fill(0, 10, fn () => ['content' => 'Ok.'])));

    $chat = Livewire::actingAs($a)->test(AgentChat::class);
    $chat->set('request', 'one')->call('send')->assertSet('notice', null);
    $chat->set('request', 'two')->call('send')->assertSet('notice', null);
    $chat->set('request', 'three')->call('send')->assertSee('hourly limit of AI requests');

    Livewire::actingAs($b)->test(AgentChat::class)->set('request', 'mine')->call('send')->assertSet('notice', null);
    expect(DB::table('agent_messages')->where('user_id', $a->id)->count())->toBe(4);
});

// Review finding (steering, 17 Nov 2026): the per-workspace hourly limit is the judge sandbox's limit. Every member lives in the
// one live workspace, so applying it to members made all farmers share one bucket; members have their own limit (R26.6).
it('does not put the members of the live workspace in one shared workspace bucket', function () {
    Members::mill();
    $a = Members::farmer('Ada');
    $b = Members::farmer('Bola');
    config()->set('inputrun.agent.per_workspace_per_hour', 1);
    config()->set('warden-kobo.members.max_ai_calls_per_hour', 5);
    foreach ([$a, $b] as $m) {
        RateLimiter::clear('member:ai:'.$m->id);
        RateLimiter::clear('agent:ws'.$m->workspace_id);
    }
    app()->instance(App\Agent\AgentClient::class, new ScriptedAgent(array_fill(0, 10, fn () => ['content' => 'Ok.'])));

    Livewire::actingAs($a)->test(AgentChat::class)->set('request', 'one')->call('send')->assertSet('notice', null);
    Livewire::actingAs($a)->test(AgentChat::class)->set('request', 'two')->call('send')->assertSet('notice', null);
    Livewire::actingAs($b)->test(AgentChat::class)->set('request', 'mine')->call('send')->assertSet('notice', null);
});
