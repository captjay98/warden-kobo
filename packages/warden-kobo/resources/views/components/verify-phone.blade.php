<div class="wk-account">
    <x-wk::account-head :title="__('wk::accounts.verify.title')" :lead="__('wk::accounts.verify.intro')" />
    <form wire:submit="verify" class="wk-form">
        <div class="wk-field">
            <label for="vp-code">{{ __('wk::accounts.verify.code') }}</label>
            <input id="vp-code" type="text" wire:model="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" aria-describedby="vp-code-hint" required>
            <p class="wk-hint" id="vp-code-hint">{{ __('wk::accounts.verify.hint') }}</p>
            @error('code') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="wk-button wk-tap">{{ __('wk::accounts.verify.submit') }}</button>
    </form>
    <x-wk::account-foot :judges="false">
        <button type="button" class="wk-button wk-button--secondary wk-tap" wire:click="resend">{{ __('wk::accounts.verify.resend') }}</button>
    </x-wk::account-foot>
</div>
