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
<div class="ir-stack">
    <h1>Buy feed</h1>
    <p class="ir-muted">Tell the buying agent what you need. It drafts an order from the {{ config('inputrun.catalog_label') }}. You approve it; the agent cannot.</p>

    @if ($off !== null)
        <p class="ir-card ir-card--stop" role="status"><x-wk::status-chip kind="blocked" label="Agent off" /> {{ $off }}</p>
    @endif

    <div class="ir-chat" aria-live="polite">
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
