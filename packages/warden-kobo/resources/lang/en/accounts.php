<?php

declare(strict_types=1);

// Default copy of the account screens. An app overrides it in lang/vendor/wk/en/accounts.php.
return [
    'waking' => 'Waking up the database. This can take up to 20 seconds after a quiet spell.',
    'simulated' => 'Simulated SMS: no real message is sent',
    'sign_up' => ['title' => 'Create your account', 'name' => 'Your name', 'phone' => 'Phone number', 'password' => 'Password (at least 8 characters)', 'submit' => 'Sign up', 'have_account' => 'Already have an account? Sign in'],
    'sign_in' => ['title' => 'Sign in', 'phone' => 'Phone number', 'password' => 'Password', 'submit' => 'Sign in', 'new_here' => 'New here? Create an account'],
    'verify' => ['title' => 'Check your phone number', 'intro' => 'We put a 6-digit code in your inbox.', 'code' => '6-digit code', 'submit' => 'Verify', 'resend' => 'Send a new code', 'done' => 'Your phone number is verified.'],
    'profile' => ['title' => 'Your account', 'payout' => 'Payout account', 'bank' => 'Bank code', 'number' => 'Account number (10 digits)', 'submit' => 'Save payout account', 'saved' => 'Saved', 'none' => 'No payout account saved yet.', 'sign_out' => 'Sign out', 'own_ai' => 'Connect your own AI', 'own_ai_intro' => 'Your AI can prepare drafts for your own deals. It cannot approve, pay or see a code. You approve in this app.'],
];
