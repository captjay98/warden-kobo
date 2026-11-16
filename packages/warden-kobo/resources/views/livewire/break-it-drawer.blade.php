{{-- Break It (design 9). Structure only. Every value below was read back from a database row after the scenario ran. --}}
@php($n = fn ($kobo) => \WardenKobo\Money\NairaFormatter::forLedger((int) $kobo))
<div class="wk-breakit" x-data="{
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
    <h2>Break It</h2>
    <p>Each scenario runs on a deliberately wrong wallet and on Warden + Kobo. The numbers come from the database rows.</p>
    <div class="wk-breakit__buttons">
        <button type="button" class="wk-console__drawer-button" wire:click="duplicateWebhook">Duplicate webhook</button>
        <button type="button" class="wk-console__drawer-button" x-on:click="race()">Double release</button>
        <button type="button" class="wk-console__drawer-button" wire:click="priceChanged">Price changed after approval</button>
        <button type="button" class="wk-console__drawer-button" wire:click="accountSwapped">Payout account swapped after approval</button>
        {{ $buttons ?? '' }}
    </div>
    @if ($error !== null)<p class="wk-console__notice" role="alert">{{ $error }}</p>@endif

    @if (isset($results['duplicate_webhook']))
        @php($r = $results['duplicate_webhook'])
        <section class="wk-breakit__result" aria-label="Duplicate webhook result">
            <h3>Duplicate webhook</h3>
            <div class="wk-breakit__cols">
                <div class="wk-breakit__naive"><h4><x-wk::status-chip kind="blocked" label="Naive wallet" /></h4>
                    <p>Credited twice: <span class="wk-mono">{{ $n($r['naive']['buyer_wallet_minor']) }}</span> (should be {{ $n($r['naive']['expected_minor']) }})</p></div>
                <div class="wk-breakit__warden"><h4><x-wk::status-chip kind="done" label="Warden + Kobo" /></h4>
                    <p>Webhook rows: <span class="wk-mono">{{ $r['warden']['webhook_rows'] }}</span> · second delivery: {{ $r['warden']['deliveries'][1] }}</p>
                    <p>Ledger entries before {{ $r['warden']['ledger_entries_before'] }}, after {{ $r['warden']['ledger_entries_after'] }}</p></div>
            </div>
        </section>
    @endif

    <section class="wk-breakit__result" aria-label="Double release result" x-show="responses.length" x-cloak>
        <h3>Double release</h3>
        <p>Two requests fired together: <span x-text="overlapped ? 'they overlapped in time' : 'they did not overlap'"></span>.</p>
        <ul><template x-for="r in responses" x-bind:key="r.attempt"><li><span class="wk-mono" x-text="'request ' + r.attempt"></span>: <span x-text="r.warden"></span></li></template></ul>
        @if (isset($results['double_release']))
            @php($r = $results['double_release'])
            <div class="wk-breakit__cols">
                <div class="wk-breakit__naive"><h4><x-wk::status-chip kind="blocked" label="Naive wallet" /></h4>
                    <p>Seller wallet <span class="wk-mono">{{ $n($r['naive']['seller_wallet_minor']) }}</span>, buyer wallet <span class="wk-mono">{{ $n($r['naive']['buyer_wallet_minor']) }}</span></p></div>
                <div class="wk-breakit__warden"><h4><x-wk::status-chip kind="done" label="Warden + Kobo" /></h4>
                    <p>State {{ $r['warden']['state'] }}, hold left <span class="wk-mono">{{ $n($r['warden']['hold_remaining_minor']) }}</span></p></div>
            </div>
        @endif
    </section>

    @foreach (['price_changed' => 'Price changed after approval', 'account_swapped' => 'Payout account swapped after approval'] as $key => $title)
        @if (isset($results[$key]))
            @php($r = $results[$key])
            <section class="wk-breakit__result" aria-label="{{ $title }} result">
                <h3>{{ $title }}</h3>
                <div class="wk-breakit__cols">
                    <div class="wk-breakit__naive"><h4><x-wk::status-chip kind="blocked" label="Naive wallet" /></h4>
                        <p>Paid <span class="wk-mono">{{ $n($r['naive']['paid_wallet_minor']) }}</span> to whatever the row said</p></div>
                    <div class="wk-breakit__warden"><h4><x-wk::status-chip kind="done" label="Warden + Kobo" /></h4>
                        <p>Refused by <span class="wk-mono">{{ $r['warden']['refused_by'] }}</span>; deal {{ $r['warden']['state'] }}</p>
                        <p>Ledger entries before {{ $r['warden']['ledger_entries_before'] }}, after {{ $r['warden']['ledger_entries_after'] }}</p></div>
                </div>
            </section>
        @endif
    @endforeach
    {{ $slot ?? '' }}
</div>
