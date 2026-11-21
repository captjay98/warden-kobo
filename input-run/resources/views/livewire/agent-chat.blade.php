@php
    $stepLabels = [
        'search_catalog' => 'Searched the '.config('inputrun.catalog_label'),
        'compare_offers' => 'Compared mills',
        'draft_order' => 'Drafted an order',
        'revise_order' => 'Changed the order',
        'cancel_draft' => 'Cancelled an order',
        'explain_order' => 'Checked the outcomes',
        'get_order_status' => 'Checked the order status',
        'list_my_orders' => 'Listed your orders',
    ];
@endphp
<div class="ir-chat-cols">
    <div class="ir-chat-head ir-stack">
        <h1>Buy feed</h1>
        <p class="ir-muted">Tell the buying agent what you need. It drafts an order from the {{ config('inputrun.catalog_label') }}. You approve it; the agent cannot.</p>
        @if ($off !== null)
            <p class="ir-card ir-card--stop" role="status"><x-wk::status-chip kind="blocked" label="Agent off" /> {{ $off }}</p>
        @endif
    </div>

    <div class="ir-stack ir-primary">
    <div class="ir-chat" aria-live="polite">
        @if ($earlier > 0)
            <button type="button" class="ir-button ir-button--secondary" wire:click="showEarlier">{{ __('outcomes.chat.earlier', ['count' => $earlier]) }}</button>
        @endif
        @foreach ($messages as $m)
            @if ($m['role'] === 'user')
                <p class="ir-bubble">{{ $m['body'] }}</p>
            @else
                <div class="ir-agent">
                    <p class="ir-label">Buying agent</p>
                    @foreach ($m['steps'] as $tool)
                        <p class="ir-step"><x-wk::icon name="search" /> {{ $stepLabels[$tool] ?? 'Used a tool' }}</p>
                    @endforeach
                    <p>{{ $m['body'] }}</p>
                    @if ($m['link'] !== null)
                        <a class="ir-button" href="{{ $m['link'] }}">Open the order</a>
                    @endif
                </div>
            @endif
        @endforeach
    </div>

    @if ($notice !== null)
        <p class="ir-error" role="alert"><x-wk::status-chip kind="blocked" /> {{ $notice }}</p>
    @endif

    <form class="ir-form" wire:submit="send">
        <div class="ir-field">
            <label for="request">What do you need?</label>
            <textarea id="request" wire:model="request" maxlength="500" placeholder="10 bags of layer feed under ₦190,000" @disabled($off !== null)></textarea>
        </div>
        <button type="submit" class="ir-button" @disabled($off !== null)>Ask the agent</button>
        <x-wk::waking-up target="send" class="ir-muted" />
    </form>
    </div>

    <aside class="ir-chat-side ir-stack" aria-label="Your drafted order">
        <section class="ir-card">
            <p class="ir-label">Latest drafted order</p>
            @if ($latest === null)
                <p class="ir-muted">When the agent drafts an order, it appears here. Nothing is paid until you approve it.</p>
            @else
                <h2>{{ $latest['mill'] }}</h2>
                <ul class="ir-list">
                    @foreach ($latest['lines'] as $line)<li>{{ $line }}</li>@endforeach
                </ul>
                <p class="ir-money"><span>Feed</span><span class="wk-mono">{{ $latest['item'] }}</span></p>
                <p class="ir-money"><span>Delivery</span><span class="wk-mono">{{ $latest['delivery'] }}</span></p>
                <p class="ir-money ir-money--total"><span>You pay</span><span class="wk-mono">{{ $latest['total'] }}</span></p>
                <x-wk::status-chip kind="waiting" label="Draft only: not paid" />
                <a class="ir-button ir-button--secondary" href="{{ $latest['link'] }}">Review this order</a>
            @endif
        </section>
    </aside>
</div>
