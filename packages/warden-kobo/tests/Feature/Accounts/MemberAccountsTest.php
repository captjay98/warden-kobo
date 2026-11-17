<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use WardenKobo\Accounts\DuplicatePhoneException;
use WardenKobo\Accounts\MemberPayoutAccountResolver;
use WardenKobo\Accounts\MemberSignIn;
use WardenKobo\Accounts\MemberSignup;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneVerification;
use WardenKobo\Accounts\VerificationFailedException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Livewire\Profile;
use WardenKobo\Livewire\SignIn;
use WardenKobo\Livewire\SignUp;
use WardenKobo\Livewire\VerifyPhone;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\InvalidCredentialsException;
use WardenKobo\Workspace\TooManyAttemptsException;
use WardenKobo\Workspace\Workspace;

// 16.3 (R21.1, R21.4-R21.12, design 20.3): member sign-up, phone check, sign-in, payout account.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->clock = new FakeClock(CarbonImmutable::parse('2026-11-20T12:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->clock);
    RateLimiter::clear('member:ip:127.0.0.1');
});

function wkRegister(string $name = 'Ada', string $phone = '0803 123 4567', string $password = 'password-one'): WkUser
{
    return app(MemberSignup::class)->register($name, $phone, $password);
}

/** The six digits of the newest verification message of a member (the test reads the simulated inbox). */
function wkOtp(WkUser $user): string
{
    $body = (string) DB::table('sms_messages')->where('to_user_id', $user->id)->where('kind', 'otp')->orderByDesc('id')->value('body');
    preg_match('/\b(\d{6})\b/', $body, $m);

    return $m[1] ?? '';
}

function wkVerified(string $name = 'Ada', string $phone = '0803 123 4567'): WkUser
{
    $user = wkRegister($name, $phone);
    app(PhoneVerification::class)->check($user, wkOtp($user));

    return $user->fresh();
}

it('registers a member in the live workspace with no email, a hashed password and an E.164 phone', function () {
    $user = wkRegister();

    $row = DB::table('users')->where('id', $user->id)->first();
    expect($row->kind)->toBe('member')
        ->and($row->phone)->toBe('+2348031234567')
        ->and($row->email)->toBeNull()
        ->and($row->phone_verified_at)->toBeNull()
        ->and((int) $row->workspace_id)->toBe(Workspace::live()->id)
        ->and($row->password)->not->toContain('password-one')
        ->and(Hash::check('password-one', $row->password))->toBeTrue();
});

it('refuses a second account on the same normalised phone and accepts the same name on another', function () {
    wkRegister('Ada', '0803 123 4567');

    expect(fn () => wkRegister('Someone', '+234 803 123 4567'))->toThrow(DuplicatePhoneException::class);
    wkRegister('Ada', '0803 123 4568');
    expect(DB::table('users')->where('name', 'Ada')->count())->toBe(2)->and(DB::table('users')->count())->toBe(2);
});

it('refuses a password under 8 characters and a name that is empty', function () {
    expect(fn () => wkRegister('Ada', '08031234567', 'short'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => wkRegister('  ', '08031234567'))->toThrow(InvalidArgumentException::class)
        ->and(DB::table('users')->count())->toBe(0);
});

it('sends a 6-digit code to the member inbox, stored hashed, with nothing readable in wk_phone_codes', function () {
    $user = wkRegister();
    $code = wkOtp($user);

    $msg = DB::table('sms_messages')->where('to_user_id', $user->id)->first();
    $row = DB::table('wk_phone_codes')->where('user_id', $user->id)->first();
    expect($code)->toMatch('/^\d{6}$/')
        ->and($msg->kind)->toBe('otp')
        ->and($msg->delivered_at)->not->toBeNull()
        ->and($msg->body)->toContain('Simulated SMS: no real message is sent')
        ->and(json_encode($row))->not->toContain($code)
        ->and($row->code_hash)->not->toBe($code)
        ->and(CarbonImmutable::parse($row->expires_at)->equalTo($this->clock->now()->addMinutes(10)))->toBeTrue();
});

it('verifies the phone once, with the right code', function () {
    $user = wkRegister();
    $code = wkOtp($user);
    $phone = app(PhoneVerification::class);

    $phone->check($user, $code);
    expect(DB::table('users')->where('id', $user->id)->value('phone_verified_at'))->not->toBeNull();

    expect(fn () => $phone->check($user, $code))->toThrow(VerificationFailedException::class);
});

it('refuses a wrong code and an expired one, and takes the digits out of the stored message once used or expired', function () {
    $user = wkRegister();
    $code = wkOtp($user);
    $wrong = $code === '000000' ? '000001' : '000000';
    $phone = app(PhoneVerification::class);

    expect(fn () => $phone->check($user, $wrong))->toThrow(VerificationFailedException::class);
    expect(DB::table('users')->where('id', $user->id)->value('phone_verified_at'))->toBeNull();

    $this->clock->advanceSeconds(10 * 60 + 1);
    try {
        $phone->check($user, $code);
        $reason = 'accepted';
    } catch (VerificationFailedException $e) {
        $reason = $e->reason;
    }
    expect($reason)->toBe('expired');
    $phone->scrubSpent($user);
    expect(DB::table('sms_messages')->where('to_user_id', $user->id)->value('body'))->not->toContain($code)->toContain('••••••');

    // used: a fresh member
    $other = wkRegister('Bola', '08031234000');
    $otherCode = wkOtp($other);
    $phone->check($other, $otherCode);
    expect(DB::table('sms_messages')->where('to_user_id', $other->id)->value('body'))->not->toContain($otherCode)->toContain('••••••');
});

it('locks verification for 15 minutes after the fifth wrong entry, even for the right code', function () {
    $user = wkRegister();
    $code = wkOtp($user);
    $wrong = $code === '000000' ? '000001' : '000000';
    $phone = app(PhoneVerification::class);

    for ($i = 0; $i < 5; $i++) {
        try {
            $phone->check($user, $wrong);
        } catch (VerificationFailedException $e) {
            expect($e->reason)->toBe($i === 4 ? 'locked' : 'wrong');
        }
    }
    try {
        $phone->check($user, $code);
        $reason = 'accepted';
    } catch (VerificationFailedException $e) {
        $reason = $e->reason;
    }
    expect($reason)->toBe('locked');

    $this->clock->advanceSeconds(15 * 60 + 1);
    $phone->issue($user);
    $phone->check($user, wkOtp($user));
    expect(DB::table('users')->where('id', $user->id)->value('phone_verified_at'))->not->toBeNull();
});

it('sends at most 3 codes an hour', function () {
    $user = wkRegister(); // send 1
    $phone = app(PhoneVerification::class);
    $phone->issue($user); // 2
    $phone->issue($user); // 3

    expect(fn () => $phone->issue($user))->toThrow(VerificationFailedException::class);
    $this->clock->advanceSeconds(3601);
    $phone->issue($user);
    expect(DB::table('wk_phone_codes')->where('user_id', $user->id)->count())->toBe(4);
});

it('signs in with phone and password, verified or not, and gives the same message for an unknown phone and a wrong password', function () {
    $user = wkRegister();
    $signIn = app(MemberSignIn::class);

    expect($signIn->attempt('0803 123 4567', 'password-one', '10.0.0.1')->id)->toBe($user->id);

    $messages = [];
    foreach ([['0803 123 4567', 'wrong-password'], ['0809 999 9999', 'password-one'], ['not a phone', 'password-one']] as [$p, $pw]) {
        try {
            $signIn->attempt($p, $pw, '10.0.0.2');
        } catch (InvalidCredentialsException $e) {
            $messages[] = $e->getMessage();
        }
    }
    expect($messages)->toHaveCount(3)->and(array_unique($messages))->toHaveCount(1);
});

it('locks a phone after five failures in 15 minutes, and an IP after five failures on any phones', function () {
    wkRegister();
    $signIn = app(MemberSignIn::class);

    for ($i = 0; $i < 5; $i++) {
        try {
            $signIn->attempt('08031234567', 'wrong-password', '10.0.0.3'.$i);
        } catch (InvalidCredentialsException) {
        }
    }
    expect(fn () => $signIn->attempt('08031234567', 'password-one', '10.0.0.9'))->toThrow(TooManyAttemptsException::class);

    for ($i = 0; $i < 5; $i++) {
        try {
            $signIn->attempt('080300000'.$i.'0', 'x', '10.9.9.9');
        } catch (InvalidCredentialsException) {
        }
    }
    expect(fn () => $signIn->attempt('08031234567', 'password-one', '10.9.9.9'))->toThrow(TooManyAttemptsException::class);
});

it('defines the verified-member gate: verified members only', function () {
    $unverified = wkRegister('Una', '08031230001');
    $verified = wkVerified('Vee', '08031230002');
    $judge = WkUser::forceCreate(['name' => 'J', 'password' => 'x', 'kind' => 'judge', 'workspace_id' => Workspace::create(['name' => 'j'])->id]);

    expect(Gate::forUser($unverified)->allows('verified-member'))->toBeFalse()
        ->and(Gate::forUser($verified)->allows('verified-member'))->toBeTrue()
        ->and(Gate::forUser($judge)->allows('verified-member'))->toBeFalse();
});

it('keeps only a fingerprint and the last 4 digits of a payout account', function () {
    $user = wkVerified();
    $store = app(PayoutAccountStore::class);

    $store->save($user, '058', '0123456789');
    $row = DB::table('wk_payout_accounts')->where('user_id', $user->id)->first();

    expect($row->last4)->toBe('6789')
        ->and($row->fingerprint)->toMatch('/^[0-9a-f]{64}$/')
        ->and(json_encode($row))->not->toContain('0123456789')
        ->and($store->fingerprintFor($user->id))->toBe($row->fingerprint)
        ->and($store->maskedLabel($user->id))->toBe('058 ••••6789');

    $store->save($user, '058', '0123456780');
    expect($store->fingerprintFor($user->id))->not->toBe($row->fingerprint)
        ->and(DB::table('wk_payout_accounts')->where('user_id', $user->id)->count())->toBe(1);
    expect(fn () => $store->save($user, '058', '12345'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $store->save($user, '058', '01234567ab'))->toThrow(InvalidArgumentException::class)
        ->and($store->fingerprintFor(999_999))->toBe('none');
});

it('resolves payout fingerprints for user refs, and a changed account blocks execute and ends in dispute', function () {
    $seller = wkVerified('Sel', '08031230003');
    $carrier = wkVerified('Car', '08031230004');
    $store = app(PayoutAccountStore::class);
    $store->save($seller, '058', '1111111111');
    $store->save($carrier, '044', '2222222222');

    $ws = Workspace::live()->id;
    $warden = new Warden($ws, $this->clock);
    $draft = $warden->draft([
        'total_minor' => 15_500_000, 'item' => ['amount_minor' => 15_000_000], 'carrier_fee_minor' => 500_000, 'return_fee_minor' => 500_000,
        'platform_fee_minor' => 225_000,
        'parties' => ['seller' => "user:{$seller->id}", 'carrier' => "user:{$carrier->id}", 'approver' => 'party:buyer'],
        'payout_accounts' => ['seller' => $store->fingerprintFor($seller->id), 'carrier' => $store->fingerprintFor($carrier->id)],
    ], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $resolver = new MemberPayoutAccountResolver();
    $escrow = new Escrow($ws, $this->clock, $resolver);

    expect($resolver->fingerprint((string) $deal->id, 'seller'))->toBe($store->fingerprintFor($seller->id))
        ->and($resolver->fingerprint((string) $deal->id, 'carrier'))->toBe($store->fingerprintFor($carrier->id));

    $escrow->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'd1');
    $escrow->apply($deal->id, EscrowEvent::Arrive, 'carrier', 'a1');

    $store->save($seller, '058', '9999999999'); // the account changes after approval (R21.11)
    $entries = DB::table('kobo_entries')->count();
    expect(fn () => $escrow->apply($deal->id, EscrowEvent::Release, 'carrier', 'r1'))->toThrow(WardenTamperException::class);

    expect(DB::table('escrow_deals')->where('id', $deal->id)->value('state'))->toBe(DealState::DisputedPendingResolution->value)
        ->and(DB::table('kobo_entries')->count())->toBe($entries);
});

it('signs a member up through the SignUp component and sends them on to verify', function () {
    Livewire::test(SignUp::class)
        ->set('name', 'Ada')->set('phone', '0803 123 4567')->set('password', 'password-one')
        ->call('submit')
        ->assertHasNoErrors();

    $this->assertAuthenticated();
    expect(DB::table('users')->where('phone', '+2348031234567')->value('kind'))->toBe('member');
});

it('shows a form error from SignUp for a taken phone, and keeps the password out of the snapshot', function () {
    wkRegister();

    $t = Livewire::test(SignUp::class)->set('name', 'Twin')->set('phone', '08031234567')->set('password', 'password-two')->call('submit');
    $t->assertHasErrors('phone');
    $this->assertGuest();
    expect(json_encode($t->snapshot))->not->toContain('password-two');
});

it('signs in through the SignIn component with one message for both failures', function () {
    wkRegister();

    $a = Livewire::test(SignIn::class)->set('phone', '08031234567')->set('password', 'nope-nope')->call('submit');
    $b = Livewire::test(SignIn::class)->set('phone', '08039999999')->set('password', 'password-one')->call('submit');
    $this->assertGuest();
    expect($a->errors()->first('phone'))->not->toBe('')->and($a->errors()->first('phone'))->toBe($b->errors()->first('phone'));

    Livewire::test(SignIn::class)->set('phone', '08031234567')->set('password', 'password-one')->call('submit')->assertHasNoErrors();
    $this->assertAuthenticated();
});

it('verifies a phone in the VerifyPhone component and labels the inbox as simulated', function () {
    $user = wkRegister();
    $code = wkOtp($user);

    $t = Livewire::actingAs($user)->test(VerifyPhone::class)->assertSee('Simulated SMS: no real message is sent');
    $t->set('code', '000000' === $code ? '000001' : '000000')->call('verify')->assertHasErrors('code');
    $t->set('code', $code)->call('verify')->assertHasNoErrors();

    expect(DB::table('users')->where('id', $user->id)->value('phone_verified_at'))->not->toBeNull()
        ->and(json_encode($t->snapshot))->not->toContain($code);
});

it('saves a payout account in the Profile component and never keeps the full number in its state', function () {
    $user = wkVerified();

    $t = Livewire::actingAs($user)->test(Profile::class)->set('bank', '058')->set('number', '0123456789')->call('save')->assertHasNoErrors();

    expect(app(PayoutAccountStore::class)->maskedLabel($user->id))->toBe('058 ••••6789')
        ->and($t->get('number'))->toBe('')
        ->and(json_encode($t->snapshot))->not->toContain('0123456789')
        ->and($t->html())->toContain('058 ••••6789')->not->toContain('0123456789');
    Livewire::actingAs($user)->test(Profile::class)->set('bank', '058')->set('number', '123')->call('save')->assertHasErrors('number');
});

it('mounts the account pages from the package', function (string $route) {
    $this->get(route($route))->assertOk();
})->with(['warden-kobo.member.signup', 'warden-kobo.member.signin']);

// 18.1: sign-up announces the new member, so an app can add its own first records (the package knows none).
it('dispatches MemberRegistered once, after the account exists', function () {
    \Illuminate\Support\Facades\Event::fake([\WardenKobo\Accounts\MemberRegistered::class]);

    $user = app(MemberSignup::class)->register('Ngozi', '08031234567', 'long-password');

    \Illuminate\Support\Facades\Event::assertDispatchedTimes(\WardenKobo\Accounts\MemberRegistered::class, 1);
    \Illuminate\Support\Facades\Event::assertDispatched(\WardenKobo\Accounts\MemberRegistered::class, fn ($e) => $e->user->is($user));
});

it('a member account label has the same shape as a sandbox account: the bank, then the masked last four', function () {
    $user = wkVerified();
    $store = app(PayoutAccountStore::class);
    $store->save($user, 'Sample', '0123454417');

    expect($store->maskedLabel($user->id))->toBe('Sample ••••4417')
        ->and($store->maskedLabel($user->id))->toMatch('/^\S+ ••••\d{4}$/');
});
