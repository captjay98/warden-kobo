<div class="wk-account">
    <h1>{{ __('wk::accounts.profile.title') }}</h1>
    <h2>{{ __('wk::accounts.profile.payout') }}</h2>
    <p>{{ $masked ?? __('wk::accounts.profile.none') }}</p>
    <form wire:submit="save" class="wk-form">
        <label for="pf-bank">{{ __('wk::accounts.profile.bank') }}</label>
        <input id="pf-bank" type="text" wire:model="bank" required>
        @error('bank') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <label for="pf-number">{{ __('wk::accounts.profile.number') }}</label>
        <input id="pf-number" type="text" wire:model="number" inputmode="numeric" autocomplete="off" maxlength="10" required>
        @error('number') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <button type="submit" class="wk-button">{{ __('wk::accounts.profile.submit') }}</button>
        @if ($saved) <p role="status">{{ __('wk::accounts.profile.saved') }}</p> @endif
    </form>
</div>
