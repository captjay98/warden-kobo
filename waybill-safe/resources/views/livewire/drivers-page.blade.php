<div class="wb-split">
    <div class="wb-split__main">
    <h1>{{ __('accounts.drivers.title') }}</h1>
    <p class="wb-muted">{{ __('accounts.drivers.intro') }}</p>
    @if (count($accepted) + count($pending) > 0)
        <div class="wb-table-head wb-table-head--drivers" aria-hidden="true">
            <span>{{ __('accounts.cols.driver') }}</span><span>{{ __('accounts.cols.phone') }}</span><span>{{ __('accounts.cols.status') }}</span><span></span>
        </div>
    @endif
    <ul class="wk-deal-list wb-deal-table wb-deal-table--drivers">
        @foreach ($accepted as $driver)
            <li class="wk-deal-row" wire:key="d-{{ $driver->id }}">
                <p class="wk-deal-row__title">{{ $driver->name }}</p>
                <p class="wk-deal-row__role wk-mono">{{ $driver->phone }}</p>
                <x-wk::status-chip kind="done" :label="__('accounts.drivers.accepted')" />
            </li>
        @endforeach
        @foreach ($pending as $invite)
            <li class="wk-deal-row" wire:key="i-{{ $invite['id'] }}">
                <p class="wk-deal-row__title">{{ $invite['name'] }}</p>
                <p class="wk-deal-row__role wk-mono">{{ $invite['phone'] }}</p>
                <x-wk::status-chip kind="waiting" :label="__('accounts.drivers.invited').' · '.__('accounts.drivers.left', ['hours' => $invite['hours']])" />
                <button type="button" class="wb-button wb-button--secondary" wire:click="cancel({{ $invite['id'] }})">{{ __('accounts.drivers.cancel') }}</button>
            </li>
        @endforeach
    </ul>
    @if (count($accepted) === 0 && count($pending) === 0)
        <p>{{ __('accounts.drivers.none') }}</p>
    @endif
    </div>
    <div class="wb-split__side">
    <form class="wb-form wb-card" wire:submit="send">
        <div class="wb-field">
            <label for="driver-phone">{{ __('accounts.drivers.phone') }}</label>
            <input id="driver-phone" class="wk-mono" type="tel" inputmode="tel" wire:model="phone" autocomplete="off" required>
        </div>
        @if ($error !== null)
            <p class="wb-error" role="alert">{{ $error }}</p>
        @endif
        <button type="submit" class="wb-button">{{ __('accounts.drivers.send') }}</button>
    </form>
    </div>
</div>
