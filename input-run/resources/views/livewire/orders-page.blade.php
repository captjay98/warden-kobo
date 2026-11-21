<div class="ir-stack ir-orders ir-primary">
    <h1>{{ __('accounts.orders.title') }}</h1>
    @if ($notice !== null)
        <p class="ir-error" role="alert">{{ $notice }}</p>
    @endif
    <div class="ir-tabs" role="group" aria-label="{{ __('accounts.orders.title') }}">
        <button type="button" class="ir-tab" wire:click="show('open')" @if ($tab === 'open') aria-current="true" @endif>{{ __('accounts.orders.open') }} · {{ count($open) }}</button>
        <button type="button" class="ir-tab" wire:click="show('finished')" @if ($tab === 'finished') aria-current="true" @endif>{{ __('accounts.orders.finished') }} · {{ count($done) }}</button>
    </div>
    @if (count($rows) > 0)
        <div class="ir-table-head" aria-hidden="true"><span>Order</span><span>Your role</span><span>State</span><span>Amount</span><span>Next step</span></div>
    @endif
    <x-wk::deal-list :rows="$rows" :now="$now">
        <x-slot:empty>
            <p>{{ __('accounts.orders.empty') }}</p>
            <a class="ir-button" href="{{ route('chat') }}">{{ __('accounts.orders.create') }}</a>
        </x-slot:empty>
        @foreach ($rows as $row)
            <x-wk::deal-row :row="$row" :now="$now" :role-label="\App\Support\RoleLabel::for($row->roleKey)"
                :state-label="__('accounts.orders.state.'.$row->state)" :href="$row->ref !== null ? route('orders.track', ['ref' => $row->ref]) : null" wire:key="row-{{ $row->kind }}-{{ $row->ref ?? $row->inviteId }}" />
        @endforeach
    </x-wk::deal-list>
    @if ($tab === 'open' && count($drafts) > 0)
        <section class="ir-stack" aria-labelledby="ir-drafts">
            <h2 id="ir-drafts">{{ __('accounts.orders.drafts') }} · {{ count($drafts) }}</h2>
            <p class="ir-muted">{{ __('accounts.orders.drafts_help') }}</p>
            <div class="ir-table-head" aria-hidden="true"><span>Order</span><span>Your role</span><span>State</span><span>Amount</span><span>Next step</span></div>
            <x-wk::deal-list :rows="$drafts" :now="$now">
                @foreach ($drafts as $row)
                    <x-wk::deal-row :row="$row" :now="$now" :role-label="\App\Support\RoleLabel::for($row->roleKey)"
                        :state-label="__('accounts.orders.state.'.$row->state)" :href="route('orders.track', ['ref' => $row->ref])" wire:key="draft-{{ $row->ref }}" />
                @endforeach
            </x-wk::deal-list>
        </section>
    @endif
    @if (count($rows) > 0)
        <a class="ir-button" href="{{ route('chat') }}">{{ __('accounts.orders.create') }}</a>
    @endif
</div>
