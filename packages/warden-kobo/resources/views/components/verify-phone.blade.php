<div class="wk-account">
    <h1>{{ __('wk::accounts.verify.title') }}</h1>
    <p>{{ __('wk::accounts.verify.intro') }}</p>
    <p class="wk-note">{{ __('wk::accounts.simulated') }}</p>
    <form wire:submit="verify" class="wk-form">
        <label for="vp-code">{{ __('wk::accounts.verify.code') }}</label>
        <input id="vp-code" type="text" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
        @error('code') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        <button type="submit" class="wk-button wk-tap">{{ __('wk::accounts.verify.submit') }}</button>
    </form>
    <button type="button" class="wk-button wk-tap" wire:click="resend">{{ __('wk::accounts.verify.resend') }}</button>
</div>
