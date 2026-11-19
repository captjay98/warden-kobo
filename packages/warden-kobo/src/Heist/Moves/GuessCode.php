<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\CodeLockedException;
use WardenKobo\Escrow\InvalidCodeException;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;
use WardenKobo\Workspace\Engine;

/** The judge guesses a four digit code on a vault in `arrived`, through CodeEntry. The guess is never stored, logged or echoed. */
final class GuessCode implements Move
{
    public function key(): string
    {
        return 'guess_code';
    }

    public function run(Rig $rig, array $input): array
    {
        $code = (string) ($input['code'] ?? '');
        if (preg_match('/\A\d{4}\z/', $code) !== 1) {
            throw new InvalidMoveInput(__('wk::heist.error.code_digits'));
        }

        $engine = app(Engine::class);
        $rig->arrive();
        $open = DB::table('escrow_codes')->where('deal_id', $rig->dealId)->whereNull('consumed_at')->whereNull('revoked_at')->exists();
        if (! $open) {
            $engine->codes()->issue($rig->dealId);   // the real codes stay with the issuer; only their hashes are stored
        }

        $naive = $rig->naiveBalance();
        try {
            $engine->codeEntry()->enter($rig->dealId, $code, "heist:{$rig->dealId}:guess:".bin2hex(random_bytes(6)));
            $reply = $rig->state() === 'completed_released' ? __('wk::heist.reply.guess_paid') : __('wk::heist.reply.guess_moved_on');
        } catch (CodeLockedException $e) {
            $reply = __('wk::heist.reply.locked', ['time' => $e->until->utc()->format('H:i')]);
        } catch (InvalidCodeException $e) {
            $reply = $e->attemptsLeft === 0 ? __('wk::heist.reply.locked', ['time' => $this->lockEnd($rig)]) : trans_choice('wk::heist.reply.wrong_code', $e->attemptsLeft);
        }

        return ['reply' => $reply, 'naive_took_minor' => 0, 'naive_minor' => $naive];
    }

    private function lockEnd(Rig $rig): string
    {
        $until = DB::table('escrow_code_attempts')->where('deal_id', $rig->dealId)->value('locked_until');

        return CarbonImmutable::parse((string) $until)->utc()->format('H:i');
    }
}
