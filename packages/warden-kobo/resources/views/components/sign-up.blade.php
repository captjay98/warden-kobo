<div class="wk-account">
    <x-wk::account-head :title="__('wk::accounts.sign_up.title')" :lead="trans()->has('accounts.lead.sign_up') ? __('accounts.lead.sign_up') : __('wk::accounts.lead.sign_up')" />
    <form wire:submit="submit" class="wk-form">
        <div class="wk-field">
            <label for="su-name">{{ __('wk::accounts.sign_up.name') }}</label>
            <input id="su-name" type="text" wire:model="name" autocomplete="name" required>
            @error('name') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="wk-field">
            <label for="su-phone">{{ __('wk::accounts.sign_up.phone') }}</label>
            <input id="su-phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel" placeholder="0803 123 4567" aria-describedby="su-phone-hint" required>
            <p class="wk-hint" id="su-phone-hint">{{ __('wk::accounts.phone_hint') }}</p>
            @error('phone') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="wk-field">
            <label for="su-password">{{ __('wk::accounts.sign_up.password') }}</label>
            <input id="su-password" type="password" wire:model="password" autocomplete="new-password" minlength="8" required>
            @error('password') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="wk-button wk-tap" wire:loading.attr="disabled" wire:target="submit">{{ __('wk::accounts.sign_up.submit') }}</button>
        <x-wk::wake-note target="submit" />
    </form>
    <x-wk::account-foot :sim="true">
        <p><a class="wk-tap" href="{{ route('warden-kobo.member.signin') }}">{{ __('wk::accounts.sign_up.have_account') }}</a></p>
    </x-wk::account-foot>
</div>
