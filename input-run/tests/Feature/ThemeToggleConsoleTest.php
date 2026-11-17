<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\Judge;
use WardenKobo\Workspace\CurrentWorkspace;

// Dark theme: the console skin carries the same theme script and toggle as every other InputRun layout.

uses(DatabaseMigrations::class);
afterEach(fn () => CurrentWorkspace::clear());

it('puts the theme script and the toggle on the judge console', function () {
    $judge = Judge::make();
    Judge::enter($judge);

    $html = (string) $this->actingAs($judge)->get('/console')->assertOk()->getContent();

    expect($html)->toContain('<script src="/js/ir-theme.js"></script>')->toContain('data-ir-theme-toggle')->toContain('aria-label="Theme: system. Switch to light"')->toContain('title="Theme: system. Switch to light"')->not->toContain('>Theme:')
        ->and(strpos($html, '/js/ir-theme.js'))->toBeLessThan(strpos($html, '</head>'));
});
