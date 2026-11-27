<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\Workspace;

// The tab-bar dot asks how many notices are unread without opening the inbox: asking must not
// mark anything read (GET /inbox does), and it needs a signed-in member.

uses(RefreshDatabase::class);

it('counts unread notices without marking them read and refuses guests', function (): void {
    $this->getJson('/api/v1/inbox/unread')->assertUnauthorized();

    $user = WkUser::forceCreate([
        'name' => 'Dot', 'email' => 'dot-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+2348012345678', 'workspace_id' => Workspace::live()->id,
    ]);
    DB::table('sms_messages')->insert([
        'workspace_id' => $user->workspace_id, 'deal_id' => null, 'to_role' => 'member', 'to_user_id' => $user->id,
        'kind' => 'notice', 'body' => 'hello', 'queued_at' => now()->toIso8601String(), 'delivered_at' => now()->toIso8601String(),
    ]);

    Sanctum::actingAs($user);
    $this->getJson('/api/v1/inbox/unread')->assertOk()->assertJsonPath('data.unread', 1);
    $this->getJson('/api/v1/inbox/unread')->assertOk()->assertJsonPath('data.unread', 1);
    $this->getJson('/api/v1/inbox')->assertOk();
    $this->getJson('/api/v1/inbox/unread')->assertOk()->assertJsonPath('data.unread', 0);
});
