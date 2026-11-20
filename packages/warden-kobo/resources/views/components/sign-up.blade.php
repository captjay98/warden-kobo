<div class="wk-account">
    <h1>{{ __('wk::accounts.sign_up.title') }}</h1>
    <form wire:submit="submit" class="wk-form">
        <label for="su-name">{{ __('wk::accounts.sign_up.name') }}</label>
        <input id="su-name" type="text" wire:model="name" autocomplete="name" required>
        @error('name') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <label for="su-phone">{{ __('wk::accounts.sign_up.phone') }}</label>
        <input id="su-phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel" required>
        @error('phone') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <label for="su-password">{{ __('wk::accounts.sign_up.password') }}</label>
        <input id="su-password" type="password" wire:model="password" autocomplete="new-password" minlength="8" required>
        @error('password') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <button type="submit" class="wk-button wk-tap" wire:loading.attr="disabled" wire:target="submit">{{ __('wk::accounts.sign_up.submit') }}</button>
        <x-wk::wake-note target="submit" />
    </form>
    <p class="wk-note">{{ __('wk::accounts.simulated') }}</p>
    <p><a class="wk-tap" href="{{ route('warden-kobo.member.signin') }}">{{ __('wk::accounts.sign_up.have_account') }}</a></p>
</div>
