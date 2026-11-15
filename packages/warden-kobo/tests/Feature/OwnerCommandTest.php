<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Workspace\Workspace;

// 8.4 (R16.1): the owner is made by an artisan command and uses the one owner workspace.

uses(DatabaseMigrations::class);

it('creates the owner user in the owner workspace', function () {
    $this->artisan('warden:owner', ['name' => 'Jamal', '--password' => 'a-long-owner-password'])->assertSuccessful();

    $user = DB::table('users')->where('name', 'Jamal')->first();
    expect($user->kind)->toBe('owner')->and((int) $user->workspace_id)->toBe(Workspace::owner()->id)
        ->and(Hash::check('a-long-owner-password', $user->password))->toBeTrue();
});

it('is repeatable: a second run changes the password and adds no user or workspace', function () {
    $this->artisan('warden:owner', ['name' => 'Jamal', '--password' => 'first-owner-password'])->assertSuccessful();
    $this->artisan('warden:owner', ['name' => 'Jamal', '--password' => 'second-owner-password'])->assertSuccessful();

    expect(DB::table('users')->where('kind', 'owner')->count())->toBe(1)->and(Workspace::where('is_owner', true)->count())->toBe(1)
        ->and(Hash::check('second-owner-password', DB::table('users')->where('name', 'Jamal')->value('password')))->toBeTrue();
});

it('refuses a short password', function () {
    $this->artisan('warden:owner', ['name' => 'Jamal', '--password' => 'short'])->assertFailed();

    expect(DB::table('users')->count())->toBe(0);
});

it('does not count the owner against the judge cap', function () {
    $this->artisan('warden:owner', ['name' => 'Jamal', '--password' => 'a-long-owner-password'])->assertSuccessful();

    expect(DB::table('users')->where('kind', 'judge')->count())->toBe(0);
});
