<?php

declare(strict_types=1);

// Review finding (Nov 2026): both apps ran on 127.0.0.1 with the same session cookie name (cookies are not port-isolated), so
// signing in to one signed you out of the other. Each app now has its own default name; SESSION_COOKIE still overrides it.

it('has its own session cookie name by default, whatever APP_waybill_safe is', function () {
    expect(config('session.cookie'))->toBe('waybill_safe_session');
});

it('keeps the cookie name out of the deploy environment, so the default is the name on the live site too', function () {
    expect((string) file_get_contents(base_path('serverless.yml')))->not->toContain('SESSION_COOKIE:');
});

it('lets SESSION_COOKIE override the default', function () {
    putenv('SESSION_COOKIE=custom_cookie');
    $_ENV['SESSION_COOKIE'] = 'custom_cookie';
    try {
        $config = require config_path('session.php');
        expect($config['cookie'])->toBe('custom_cookie');
    } finally {
        putenv('SESSION_COOKIE');
        unset($_ENV['SESSION_COOKIE']);
    }
});
