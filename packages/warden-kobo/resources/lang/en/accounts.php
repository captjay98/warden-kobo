<?php

declare(strict_types=1);

// Default copy of the account screens. An app overrides it in lang/vendor/wk/en/accounts.php.
return [
    'waking' => 'Waking up the database. This can take up to 20 seconds after a quiet spell.',
    'phone_hint' => 'A Nigerian number, for example 0803 123 4567. No real SMS is sent in this sandbox.',
    'judges' => ['prompt' => 'Judging Kiroween?', 'link' => 'Try the sandbox'],
    'not_judge' => ['prompt' => 'Not a judge?', 'link' => 'Create a member account'],
    'judge' => ['signed_up' => ['prompt' => 'Already signed up?', 'link' => 'Sign in'], 'new_here' => ['prompt' => 'New here?', 'link' => 'Use the access code']],
    'links' => ['label' => 'Account links', 'sign_in' => 'Sign in', 'sign_up' => 'Sign up'],
    'lead' => [
        'sign_up' => 'A name, a phone number and a password. No email.',
        'sign_in' => 'Use the phone number and password you signed up with.',
        'verify' => 'Enter the 6-digit code from your inbox.',
        'profile' => 'Where your share of a deal is paid.',
        'judge_sign_up' => 'Enter the access code from the testing instructions, then choose a judge name and a password. No email is needed.',
        'judge_sign_in' => 'Use the judge name and password you chose.',
    ],
    'simulated' => 'Simulated SMS: no real message is sent',
    'sign_up' => ['title' => 'Create your account', 'name' => 'Your name', 'phone' => 'Phone number', 'password' => 'Password (at least 8 characters)', 'submit' => 'Sign up', 'have_account' => ['prompt' => 'Already have an account?', 'link' => 'Sign in']],
    'sign_in' => ['title' => 'Sign in', 'phone' => 'Phone number', 'password' => 'Password', 'submit' => 'Sign in', 'new_here' => ['prompt' => 'New here?', 'link' => 'Create an account']],
    'verify' => ['title' => 'Check your phone number', 'intro' => 'We put a 6-digit code in your inbox.', 'hint' => 'The code is in your in-app inbox. No real SMS is sent in this sandbox.', 'code' => '6-digit code', 'submit' => 'Verify', 'resend' => 'Send a new code', 'done' => 'Your phone number is verified.'],
    'profile' => ['title' => 'Your account', 'payout' => 'Payout account', 'bank' => 'Bank code', 'number' => 'Account number (10 digits)', 'submit' => 'Save payout account', 'saved' => 'Saved', 'none' => 'No payout account saved yet.', 'sign_out' => 'Sign out', 'own_ai' => 'Connect your own AI', 'own_ai_intro' => 'Your AI can prepare drafts for your own deals. It cannot approve, pay or see a code. You approve in this app.'],
];
