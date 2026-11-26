<?php

declare(strict_types=1);

test('mai-gida edge landing and v1 ping respond cleanly', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertHeader('Cache-Control', 'public, s-maxage=300, stale-while-revalidate=86400');

    $this->getJson('/api/v1/ping')
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.app', 'mai-gida');
});
