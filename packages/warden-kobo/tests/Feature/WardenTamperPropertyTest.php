<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\Gen;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;

uses(DatabaseMigrations::class);

/** P3 (R11.3): any single-digit change to the stored payload JSON, or any changed live fingerprint, blocks execute with zero new rows. */
it('P3: a mutated payload or a changed fingerprint throws WardenTamperException with zero new entries', function () {
    $gen = Gen::fromEnv();
    $ws = LedgerSeed::workspace();
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $resolver = new ArrayPayoutAccountResolver();
    $warden = new Warden($ws, $clock, null, $resolver);
    $plan = new MoneyPlan(captures: [['role' => 'seller', 'ref' => 'party:seller', 'amount_minor' => 1000]]);

    for ($i = 0; $i < 25; $i++) {
        $item = $gen->int(1000, 90_000_000);
        $payload = [
            'total_minor' => $item + 500_000,
            'item' => ['amount_minor' => $item],
            'carrier_fee_minor' => 500_000,
            'parties' => ['seller' => 'party:seller', 'approver' => 'party:buyer'],
            'payout_accounts' => ['seller' => 'fp-seller-'.$gen->digits(6)],
        ];
        $draft = $warden->draft($payload, 'p');
        $deal = $warden->approve($draft, $draft->payloadHash, 'a');
        $resolver->set((string) $deal->id, 'seller', $payload['payout_accounts']['seller']);
        $before = [DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count()];

        if ($gen->bool()) {
            $json = Canonical::encode($payload);
            $digits = [];
            foreach (str_split($json) as $pos => $ch) {
                if (ctype_digit($ch)) {
                    $digits[] = $pos;
                }
            }
            $pos = $digits[$gen->int(0, count($digits) - 1)];
            $new = (string) (((int) $json[$pos] + $gen->int(1, 9)) % 10);
            // Keep it valid JSON: never write a leading zero in front of other digits.
            if ($new === '0' && $pos > 0 && ! ctype_digit($json[$pos - 1]) && isset($json[$pos + 1]) && ctype_digit($json[$pos + 1])) {
                $new = '1' === $json[$pos] ? '2' : '1';
            }
            $mutated = substr_replace($json, $new, $pos, 1);
            DB::table('warden_drafts')->where('id', $draft->id)->update(['payload' => $mutated]);
            $expect = 'payload';
        } else {
            $resolver->set((string) $deal->id, 'seller', 'fp-other-'.$gen->digits(6));
            $expect = 'payout_account';
        }

        try {
            $warden->execute($deal, $plan, "p3:{$i}");
            $this->fail("seed {$gen->seed} iteration {$i}: execute did not throw");
        } catch (WardenTamperException $e) {
            expect($e->check)->toBe($expect, "seed {$gen->seed} iteration {$i}");
        }
        expect([DB::table('kobo_entries')->count(), DB::table('kobo_postings')->count()])->toBe($before, "seed {$gen->seed} iteration {$i}");
    }
});
