<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('prints no code, token, hash or verification digits on any ops page or the CSV', function () {
    OpsWorld::boot();
    $live = Workspace::live()->id;
    $staff = OpsWorld::user('member', $live, ['resolver' => null]);
    $deal = OpsWorld::deal($live);
    $secrets = ['RELEASEHASHVALUE'.str_repeat('a', 40), 'SALTVALUE'.str_repeat('b', 20), 'INVITETOKENHASH'.str_repeat('c', 40), 'PHONECODEHASH'.str_repeat('d', 40)];
    DB::table('escrow_codes')->insert(['workspace_id' => $live, 'deal_id' => $deal['id'], 'kind' => 'release', 'code_hash' => $secrets[0], 'salt' => $secrets[1], 'created_at' => now()]);
    DB::table('wk_invites')->insert(['workspace_id' => $live, 'kind' => 'deal', 'issuer_user_id' => $staff->id, 'role' => 'carrier', 'token_hash' => substr($secrets[2], 0, 55).str_repeat('0', 9), 'expires_at' => now()->addDay(), 'created_at' => now()]);
    DB::table('wk_phone_codes')->insert(['workspace_id' => $live, 'user_id' => $staff->id, 'code_hash' => $secrets[3], 'salt' => 's', 'expires_at' => now()->addDay(), 'created_at' => now()]);
    DB::table('sms_messages')->insert(['workspace_id' => $live, 'deal_id' => $deal['id'], 'to_role' => 'buyer', 'kind' => 'otp', 'body' => 'code 135790', 'queued_at' => now()]);
    $draftToken = (string) DB::table('warden_drafts')->where('ref', $deal['ref'])->value('token');

    $bodies = [];
    foreach (['/ops', '/ops/escrows', '/ops/escrows/'.$deal['ref'], '/ops/ledger', '/ops/warden', '/ops/people', '/ops/system'] as $p) {
        $bodies[] = $this->actingAs($staff)->get($p)->assertOk()->getContent();
    }
    $bodies[] = $this->actingAs($staff)->get('/ops/ledger/export.csv')->assertOk()->streamedContent();
    $all = implode("\n", $bodies);
    foreach ([...$secrets, '135790', $draftToken] as $secret) {
        expect($all)->not->toContain($secret);
    }
});
