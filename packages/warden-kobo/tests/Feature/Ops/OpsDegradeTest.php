<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Tests\Support\OpsWorld;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('says so, and does not fail, when a table is missing', function () {
    $this->clock = OpsWorld::boot();
    $live = Workspace::live()->id;
    $staff = OpsWorld::user('member', $live, ['resolver' => null]);
    Schema::dropIfExists('webhook_events');
    $this->actingAs($staff)->get('/ops')->assertOk()->assertSee('Not available in this app: webhook_events does not exist');
});
