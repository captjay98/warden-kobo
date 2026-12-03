<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

it('lets a party log row carry no draft, and keeps the log append-only', function () {
    OpsWorld::boot();
    $live = Workspace::live()->id;
    $u = OpsWorld::user('member', $live);
    $nullable = DB::selectOne("select is_nullable from information_schema.columns where table_name = 'wk_party_log' and column_name = 'draft_id'");
    expect($nullable->is_nullable)->toBe('YES');
    expect(DB::selectOne("select 1 as x from information_schema.columns where table_name = 'wk_party_log' and column_name = 'scope_ref'"))->not->toBeNull();
    $id = DB::table('wk_party_log')->insertGetId(['workspace_id' => $live, 'draft_id' => null, 'role' => 'resolver', 'user_id' => $u->id, 'action' => 'grant', 'actor_user_id' => null, 'at' => now()]);
    expect(fn () => DB::table('wk_party_log')->where('id', $id)->update(['action' => 'revoke']))->toThrow(\Illuminate\Database\QueryException::class);
});
