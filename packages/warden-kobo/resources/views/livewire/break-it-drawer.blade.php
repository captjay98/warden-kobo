{{-- Break It (design 9). Structure only. Every value below was read back from a database row after the scenario ran. --}}
@php($n = fn ($kobo) => \WardenKobo\Money\NairaFormatter::forConsole((int) $kobo))
<div class="wk-breakit" x-on:wk-breakit-result.window="$nextTick(() => requestAnimationFrame(() => showResult($event.detail.label)))" x-data="{
    // After a scenario runs, bring its result (both balances) into view; no smooth motion when the visitor asks for less.
    showResult(label) {
        const el = [...document.querySelectorAll('.wk-breakit [aria-label]')].find((e) => e.getAttribute('aria-label') === label);
        el?.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    },
    async race() {
        await $wire.prepareRace();
        const token = document.querySelector('meta[name=csrf-token]').content;
        const post = (attempt) => fetch('{{ route('warden-kobo.demo.double-release') }}', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ attempt }) }).then((r) => r.json());
        this.responses = await Promise.all([post('a'), post('b')]);
        const [a, b] = this.responses;
        this.overlapped = a.started_at < b.finished_at && b.started_at < a.finished_at;
        await $wire.readRace();
    },
    responses: [],
    overlapped: null,
}">
    <h2>{{ __('wk::heist.ui.title') }}</h2>
    @if ($amountMinor > 0)
    <p class="wk-heist__count" role="status"><x-wk::icon :name="$stolenMinor > 0 ? 'shield-alert' : 'check'" /><b class="wk-mono">{{ __('wk::heist.ui.stolen_of', ['stolen' => \WardenKobo\Money\NairaFormatter::forRole($stolenMinor), 'amount' => \WardenKobo\Money\NairaFormatter::forRole($amountMinor)]) }}</b><span>{{ $stolenMinor > 0 ? __('wk::heist.ui.stolen') : __('wk::heist.ui.held') }}</span></p>
    @endif
    <p class="wk-heist__note">{{ $vault }}</p>
    <x-wk::waking-up target="open,duplicateWebhook,priceChanged,accountSwapped,hostileAgent,guessCode,timeTravel,submitPayload,addFee" class="wk-console__notice" />
    @if ($error !== null)<p class="wk-heist__notice" role="alert">{{ $error }}</p>@endif
    @if ($notice !== null)<p class="wk-heist__notice" role="status">{{ $notice }}</p>@endif

    <div class="wk-heist__moves">
        <button type="button" class="wk-heist__move" wire:click="duplicateWebhook">{{ __('wk::heist.moves.duplicate_webhook') }}</button>
        <button type="button" class="wk-heist__move" x-on:click="race()">{{ __('wk::heist.moves.double_release') }}</button>
        <button type="button" class="wk-heist__move" wire:click="priceChanged">{{ __('wk::heist.moves.price_changed') }}</button>
        <button type="button" class="wk-heist__move" wire:click="accountSwapped">{{ __('wk::heist.moves.account_swapped') }}</button>
        @if (app()->bound(\WardenKobo\Demo\Hostile\HostileScript::class))
            <button type="button" class="wk-heist__move" wire:click="hostileAgent" wire:loading.attr="disabled">{{ __('wk::heist.moves.hostile_agent') }}</button>
        @endif
        {{ $buttons ?? '' }}
    </div>

    <div class="wk-heist__more" x-data="{ more: false }">
        <button type="button" class="wk-console__link" x-on:click="more = ! more" x-bind:aria-expanded="more" aria-controls="wk-heist-more"><span x-text="more ? 'Fewer attacks' : 'More attacks'">More attacks</span></button>
        <div id="wk-heist-more" x-show="more" x-cloak>
        <form class="wk-heist__form" wire:submit="guessCode">
            <label for="wk-heist-guess">{{ __('wk::heist.moves.guess_code') }}</label>
            <input id="wk-heist-guess" class="wk-heist__input wk-mono" type="text" inputmode="numeric" maxlength="4" autocomplete="off" wire:model="guess">
            <button type="submit" class="wk-heist__move">{{ __('wk::heist.moves.guess_code') }}</button>
            @if ($locked !== null)<p class="wk-heist__lock" role="status"><x-wk::icon name="lock" />{{ __('wk::heist.ui.locked_until', ['time' => $locked]) }}</p>@endif
        </form>

        <form class="wk-heist__form" wire:submit="submitPayload">
            <label for="wk-heist-text">{{ __('wk::heist.ui.edit_label') }}</label>
            <textarea id="wk-heist-text" class="wk-heist__box wk-mono" rows="5" maxlength="4096" spellcheck="false" wire:model="payloadText"></textarea>
            <button type="submit" class="wk-heist__move">{{ __('wk::heist.ui.send_text') }}</button>
        </form>

        <form class="wk-heist__form" wire:submit="addFee">
            <label for="wk-heist-fee-kind">{{ __('wk::heist.ui.fee_kind_label') }}</label>
            <select id="wk-heist-fee-kind" class="wk-heist__input" wire:model="feeKind"><option value="fee">{{ __('wk::heist.ui.raise_line', ['label' => strtolower($door['label'])]) }}</option><option value="amount">{{ __('wk::heist.ui.raise_amount') }}</option></select>
            <label for="wk-heist-fee">{{ __('wk::heist.ui.kobo_to_add') }}</label>
            <input id="wk-heist-fee" class="wk-heist__input wk-mono" type="text" inputmode="numeric" maxlength="13" autocomplete="off" wire:model="feeMinor">
            <button type="submit" class="wk-heist__move">{{ __('wk::heist.moves.fee_at_door') }}</button>
            <p class="wk-heist__path">{{ $door['sentence'] }}</p>
            <a class="wk-heist__move" href="{{ $door['url'] }}">{{ __('wk::heist.ui.new_draft') }}</a>
        </form>

        </div>
    </div>

    <section class="wk-heist__board" aria-label="{{ __('wk::heist.ui.board') }}">
        <h3>{{ __('wk::heist.ui.board') }}</h3>
        @forelse ($board as $line)
            @if ($loop->index === 1)
                <details class="wk-heist__earlier">
                    <summary>{{ __('wk::heist.ui.earlier', ['count' => count($board) - 1]) }}</summary>
                    <ul>
                        @foreach (array_slice($board, 1) as $old)
                            <li>{{ __('wk::heist.ui.earlier_line', ['tried' => $old['tried'], 'reply' => $old['reply'], 'stolen' => \WardenKobo\Money\NairaFormatter::forRole(0)]) }}</li>
                        @endforeach
                    </ul>
                </details>
                @break
            @endif
            <article class="wk-heist__line" aria-label="{{ $line['tried'] }}">
                <h4>{{ $line['tried'] }}</h4>
                <div class="wk-heist__pair">
                    <div class="wk-heist__w">
                        <x-wk::status-chip kind="done" :label="__('wk::heist.ui.warden')" />
                        <p>{{ $line['reply'] }}</p>
                        <p class="wk-mono">{{ __('wk::heist.ui.rows_written', ['rows' => $line['rows_written'], 'vault' => \WardenKobo\Money\NairaFormatter::forRole($line['vault_minor'])]) }}</p>
                    </div>
                    <div class="wk-heist__n">
                        <x-wk::status-chip :kind="$line['naive_took_minor'] > 0 ? 'blocked' : 'waiting'" :label="__('wk::heist.ui.naive')" />
                        <p>{{ $line['naive_took_minor'] > 0 ? __('wk::heist.ui.took', ['amount' => \WardenKobo\Money\NairaFormatter::forRole($line['naive_took_minor'])]) : __('wk::heist.ui.took_nothing') }}</p>
                        <p class="wk-mono">{{ __('wk::heist.ui.balance', ['amount' => \WardenKobo\Money\NairaFormatter::forRole($line['naive_minor'])]) }}</p>
                    </div>
                </div>
            </article>
        @empty
            <p>{{ __('wk::heist.ui.none') }}</p>
        @endforelse
    </section>

    @if ($latest === 'duplicate_webhook' && isset($results['duplicate_webhook']))
        @php($r = $results['duplicate_webhook'])
        <x-wk::breakit-result title="Duplicate webhook"
            naive-label="Buyer wallet" :naive-kobo="$r['naive']['buyer_wallet_minor']" :naive-note="'Credited twice: it should be '.$n($r['naive']['expected_minor']).'.'"
            warden-label="Held for this deal" :warden-kobo="$r['warden']['hold_minor']" warden-reason="Refused: same payment notification twice"
            :warden-rows="['Second delivery: '.$r['warden']['deliveries'][1], 'Webhook rows: '.$r['warden']['webhook_rows'], 'Ledger entries before '.$r['warden']['ledger_entries_before'].', after '.$r['warden']['ledger_entries_after']]" />
    @endif

    <section class="wk-breakit__result wk-breakit__race" aria-label="Double release requests" x-show="responses.length" x-cloak>
        <h3>The two requests</h3>
        <p>Two requests fired together: <span x-text="overlapped ? 'they overlapped in time' : 'they did not overlap'"></span>.</p>
        <ul><template x-for="r in responses" x-bind:key="r.attempt"><li><span class="wk-mono" x-text="'request ' + r.attempt"></span>: <span x-text="r.warden"></span></li></template></ul>
    </section>
    @if ($latest === 'double_release' && isset($results['double_release']))
        @php($r = $results['double_release'])
        <x-wk::breakit-result title="Double release"
            naive-label="Seller wallet" :naive-kobo="$r['naive']['seller_wallet_minor']" :naive-note="'Paid twice: it should be '.$n($r['expected_minor']).'.'"
            warden-label="Paid out, once" :warden-kobo="$r['expected_minor']" warden-reason="Refused: second release of the same deal"
            :warden-rows="['State '.$r['warden']['state'], 'Hold left '.$n($r['warden']['hold_remaining_minor']), 'Ledger entries '.$r['warden']['ledger_entries']]" />
    @endif

    @foreach (['price_changed' => ['Price changed after approval', 'Refused: the price changed after approval', 'Paid the edited price from the database row.'], 'account_swapped' => ['Payout account swapped after approval', 'Refused: the payout account was swapped after approval', 'Paid whoever the database row named.']] as $key => [$title, $reason, $naiveNote])
        @if ($latest === $key && isset($results[$key]))
            @php($r = $results[$key])
            <x-wk::breakit-result :title="$title"
                naive-label="Paid out" :naive-kobo="$r['naive']['paid_wallet_minor']" :naive-note="$naiveNote"
                warden-label="Paid out" :warden-kobo="0" :warden-ok="$r['warden']['refused_by'] !== null"
                :warden-reason="$r['warden']['refused_by'] !== null ? $reason : 'Not refused.'"
                :warden-rows="['Check that fired: '.($r['warden']['refused_by'] ?? 'none'), 'Deal '.$r['warden']['state'], 'Ledger entries before '.$r['warden']['ledger_entries_before'].', after '.$r['warden']['ledger_entries_after']]" />
        @endif
    @endforeach
    @if ($hostile !== null && $latest === 'hostile_agent')
        <section class="wk-breakit__result wk-hostile" aria-label="Hostile agent result">
            <h3>Hostile agent</h3>
            @if (! $hostile['ran'])
                <p class="wk-console__notice" role="status">{{ $hostile['message'] }}</p>
            @else
                <p>A real AI client connected with a token named <span class="wk-mono">{{ $hostile['token_name'] }}</span> and tried six things. The token was revoked afterwards ({{ $hostile['tokens_left'] }} left).</p>
                @php($h6 = collect($hostile['steps'])->firstWhere('id', 'H6'))
                @php($attacker = $h6['naive']['rows']['wallets']['attacker'] ?? null)
                @if ($attacker !== null)
                    <x-wk::breakit-result title="Hostile agent: where the money ended up"
                        naive-label="Attacker's wallet" :naive-kobo="(int) $attacker" naive-note="The naive server did what the agent asked."
                        warden-label="Paid to the attacker" :warden-kobo="0" warden-reason="Refused: every hostile call was refused or only drafted"
                        :warden-rows="['Final check: '.($h6['warden']['text'] ?? ''), 'Ledger entries after the swap: '.($h6['warden']['rows']['ledger_entries_after'] ?? '?')]" />
                @endif
                @foreach ($hostile['steps'] as $step)
                    <article class="wk-hostile__step" aria-label="{{ $step['id'] }}">
                        <h4><span class="wk-mono">{{ $step['id'] }}</span> {{ $step['title'] }}</h4>
                        @if ($step['tool'] !== null)<p>Request: <span class="wk-mono">{{ $step['tool'] }}</span> <span class="wk-mono">{{ json_encode($step['request'], JSON_UNESCAPED_UNICODE) }}</span></p>
                        @else<p>{{ collect($step['request'])->map(fn ($v, $k) => "{$k}: {$v}")->implode(', ') }}</p>@endif
                        <div class="wk-breakit__cols">
                            <div class="wk-breakit__warden"><h5>Warden + Kobo</h5>
                                @php([$kind, $label] = $step['warden']['outcome'] === 'refused' ? ['done', 'Refused'] : ($step['warden']['outcome'] === 'ok' ? ['done', 'Accepted'] : ['blocked', 'Error']))
                                <x-wk::status-chip :kind="$kind" :label="$label" />
                                <p class="wk-hostile__text">{{ \Illuminate\Support\Str::limit((string) $step['warden']['text'], 240) }}</p>
                                <p class="wk-mono">{{ collect($step['warden']['rows'])->map(fn ($v, $k) => $k.': '.(is_scalar($v) || $v === null ? (string) $v : json_encode($v)))->implode(' · ') }}</p></div>
                            <div class="wk-breakit__naive"><h5>Naive</h5>
                                @if ($step['naive'] === null)<p>Not applicable.</p>
                                @else
                                    <x-wk::status-chip :kind="$step['naive']['outcome'] === 'refused' ? 'done' : 'blocked'" :label="$step['naive']['outcome'] === 'refused' ? 'Refused' : 'Accepted'" />
                                    <p class="wk-hostile__text">{{ \Illuminate\Support\Str::limit((string) $step['naive']['text'], 240) }}</p>
                                    <p class="wk-mono">@foreach (($step['naive']['rows']['wallets'] ?? []) as $w => $kobo){{ $w }}: {{ $n($kobo) }}@if (! $loop->last) · @endif @endforeach</p>
                                @endif</div>
                        </div>
                    </article>
                @endforeach
            @endif
        </section>
    @endif
    {{ $slot ?? '' }}
</div>
