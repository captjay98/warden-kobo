<?php

declare(strict_types=1);

use App\Contracts\QuoteParserInterface;
use App\Services\Quotes\QuoteCheckService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

// MG-R8.3 / MG-R9 / design §7, §9: the WhatsApp quote bot — messy Pidgin/English quotes in,
// a deterministic plain-words fee audit with exact integer-kobo blocked-fee savings out, and
// an `/l/{token}` draft link. No AI computes money (R9.1); no kobo word or code ever leaks
// into user-facing copy (R4.1, R7.4).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
});

/** Messy Pidgin quote, exactly as an agent would type it on WhatsApp. */
function pidginLagosQuote(): string
{
    return 'Oga abeg, rent na N1,200,000 per year for 2 bedroom flat for Yaba, Lagos. '
        .'Agency fee na 15%. Inspection fee na N20,000 before you see am.';
}

test('parses messy Pidgin Lagos quote and flags 15% agency + inspection fee', function (): void {
    $parsed = app(QuoteParserInterface::class)->parse(pidginLagosQuote());

    expect($parsed['rent_naira'])->toBe(1_200_000)
        ->and($parsed['agency_pct'])->toBe(15.0)
        ->and($parsed['inspection_naira'])->toBe(20_000)
        ->and($parsed['bedrooms'])->toBe(2)
        ->and($parsed['city'])->toBe('Lagos');

    $audit = app(QuoteCheckService::class)->check(null, null, 'whatsapp', 'LA', $parsed, pidginLagosQuote());

    expect($audit['verdict'])->toBe('flagged')
        ->and(collect($audit['violations'])->pluck('code')->all())->toEqualCanonicalizing(['agency_over_cap', 'inspection_fee_refused']);
});

test('computes exact blocked-fee savings in kobo', function (): void {
    $parsed = app(QuoteParserInterface::class)->parse(pidginLagosQuote());

    // Lagos caps a single-agent fee at 10% and refuses inspection fees outright:
    // the 15% agency fee on ₦1,200,000 rent is ₦180,000 plus the ₦20,000 inspection fee.
    $audit = app(QuoteCheckService::class)->check(null, null, 'whatsapp', 'LA', $parsed, pidginLagosQuote());

    expect($audit['blocked_fees_minor'])->toBe(20_000_000)
        ->and(is_int($audit['blocked_fees_minor']))->toBeTrue();
});

test('WhatsApp webhook returns plain audit + /l/token link', function (): void {
    $res = $this->postJson('/api/v1/webhooks/whatsapp', [
        'state' => 'LA',
        'entry' => [
            ['changes' => [[
                'value' => ['messages' => [[
                    'from' => '+2348012345678',
                    'text' => ['body' => pidginLagosQuote()],
                ]]],
            ]]],
        ],
    ]);

    $res->assertOk()->assertJsonPath('ok', true);

    $reply = (string) $res->json('data.reply');
    expect($reply)->toContain('Lagos')
        ->and(strtolower($reply))->toContain('agency')
        ->and($reply)->toContain('inspection')
        ->and($reply)->toContain('₦200,000')      // exact blocked fees, Naira display only
        ->and($reply)->not->toContain('kobo')     // never the word kobo on user surfaces
        ->and($res->json('data.blocked_fees_minor'))->toBe(20_000_000)
        ->and($res->json('data.share_link'))->toMatch('#^/l/[a-f0-9]{24}$#');

    // The audit is stored, append-only, tagged with the whatsapp channel.
    $row = DB::table('quote_checks')->where('channel', 'whatsapp')->first();
    expect($row)->not->toBeNull()
        ->and($row->verdict)->toBe('flagged')
        ->and($row->blocked_fees_minor)->toBe(20_000_000)
        ->and($row->state)->toBe('LA');
});

it('answers the Meta webhook verification handshake with the challenge only for the right token', function () {
    config(['mai-gida.whatsapp.verify_token' => 'hub-token-1']);

    $this->get('/api/v1/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=hub-token-1&hub.challenge=1158201444')
        ->assertOk()->assertSeeText('1158201444', false);

    $this->get('/api/v1/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=1158201444')
        ->assertForbidden();

    config(['mai-gida.whatsapp.verify_token' => '']);
    $this->get('/api/v1/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=&hub.challenge=1')
        ->assertForbidden();
});
