<div class="wk-account">
    <x-wk::account-head :title="__('wk::accounts.sign_in.title')" :lead="trans()->has('accounts.lead.sign_in') ? __('accounts.lead.sign_in') : __('wk::accounts.lead.sign_in')" />
    <form wire:submit="submit" class="wk-form">
        <div class="wk-field">
            <label for="si-phone">{{ __('wk::accounts.sign_in.phone') }}</label>
            <input id="si-phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel" placeholder="0803 123 4567" aria-describedby="si-phone-hint" required>
            <p class="wk-hint" id="si-phone-hint">{{ __('wk::accounts.phone_hint') }}</p>
            @error('phone') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="wk-field">
            <label for="si-password">{{ __('wk::accounts.sign_in.password') }}</label>
            <input id="si-password" type="password" wire:model="password" autocomplete="current-password" required>
        </div>

        <button type="submit" class="wk-button wk-tap" wire:loading.attr="disabled" wire:target="submit">{{ __('wk::accounts.sign_in.submit') }}</button>
        <x-wk::wake-note target="submit" />
    </form>
    <x-wk::account-foot>
        <p><a class="wk-tap" href="{{ route('warden-kobo.member.signup') }}">{{ __('wk::accounts.sign_in.new_here') }}</a></p>
        <p class="wk-note">{{ __('wk::accounts.simulated') }}</p>
    </x-wk::account-foot>
</div>
