<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use Tests\Support\Members;
use WardenKobo\Workspace\CurrentWorkspace;

// EDGE-R1.1 to R1.3, R7.1, R7.4, design 1, EP1 to EP3: the landing is the same cacheable page for everyone.

uses(DatabaseMigrations::class);

// Livewire keeps "a component rendered" in a static; a real request starts clean, so the test does too.
beforeEach(fn () => \Livewire\Livewire::flushState());
afterEach(fn () => CurrentWorkspace::clear());

it('zero DB queries on /', function () {
    $queries = [];
    DB::listen(function ($q) use (&$queries) {
        $queries[] = $q->sql;
    });

    $this->get('/')->assertOk();

    expect($queries)->toBe([]);
});

it('no Set-Cookie on /', function () {
    $response = $this->get('/')->assertOk();

    expect($response->headers->getCookies())->toBe([])->and($response->headers->has('Set-Cookie'))->toBeFalse();
});

it('Cache-Control is public, s-maxage=300, stale-while-revalidate=86400', function () {
    expect($this->get('/')->headers->get('Cache-Control'))->toBe('public, s-maxage=300, stale-while-revalidate=86400');
});

it('same bytes for guest, member and judge', function () {
    $guest = $this->get('/')->assertOk()->getContent();
    $member = $this->actingAs(Members::farmer("Ada"))->get('/')->assertOk()->getContent();
    $judge = $this->actingAs(Judge::make())->get('/')->assertOk()->getContent();

    expect($member)->toBe($guest)->and($judge)->toBe($guest);
});

it('no csrf token in the page', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('csrf')->and($html)->not->toContain('name="_token"');
});
