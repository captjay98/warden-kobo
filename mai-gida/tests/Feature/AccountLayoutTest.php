<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use WardenKobo\Workspace\CurrentWorkspace;

// Live finding 3 Dec 2026: the member and judge account pages rendered in the package's bare fallback layout, with no stylesheet.

uses(RefreshDatabase::class);

afterEach(fn () => CurrentWorkspace::clear());

it('renders the member and judge account pages in the MaiGida layout with its stylesheets', function (string $path) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)->toContain('<link rel="stylesheet" href="/css/theme.css">')
        ->and($html)->toContain('<link rel="stylesheet" href="/css/app.css">')
        ->and($html)->toContain('MaiGida');
})->with(['/sign-in', '/sign-up', '/judge/login', '/judge/signup']);
