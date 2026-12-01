<?php

declare(strict_types=1);

// Compare round 9, B6 and B7: a refusal says why and, for the rate limit, how long to wait.

test('B7: the rate limit says how long to wait and keeps the Retry-After header', function (): void {
    for ($i = 0; $i < 120; $i++) {
        $this->getJson('/api/v1/states');
    }

    $res = $this->getJson('/api/v1/states');

    $res->assertStatus(429);
    $wait = (int) $res->headers->get('Retry-After');
    expect($wait)->toBeGreaterThan(0)->toBeLessThanOrEqual(60);
    expect($res->json('error.message'))
        ->toContain('Too many requests')
        ->toContain("{$wait} second");
    expect($res->json('error.fields.retry_after'))->toBe((string) $wait);
});
