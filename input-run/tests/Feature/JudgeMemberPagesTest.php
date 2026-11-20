<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\Judge;
use WardenKobo\Workspace\CurrentWorkspace;

// In-app review 10(f): a judge who types a member page's address lands on the console, not on a bare 404. Nothing is read from the request.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

it('sends a judge from the member pages to the console', function (string $path) {
    $this->actingAs(Judge::make())->get($path)->assertRedirect(route('console'));
})->with(['/orders', '/inbox', '/drivers']);
