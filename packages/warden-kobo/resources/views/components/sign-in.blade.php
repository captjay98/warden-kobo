<div class="wk-account">
    <h1>{{ __('wk::accounts.sign_in.title') }}</h1>
    <form wire:submit="submit" class="wk-form">
        <label for="si-phone">{{ __('wk::accounts.sign_in.phone') }}</label>
        <input id="si-phone" type="tel" wire:model="phone" autocomplete="tel" inputmode="tel" required>
        @error('phone') <p class="wk-error" role="alert">{{ $message }}</p> @enderror

        <label for="si-password">{{ __('wk::accounts.sign_in.password') }}</label>
        <input id="si-password" type="password" wire:model="password" autocomplete="current-password" required>

        <button type="submit" class="wk-button wk-tap" wire:loading.attr="disabled" wire:target="submit">{{ __('wk::accounts.sign_in.submit') }}</button>
        <x-wk::wake-note target="submit" />
    </form>
    <p><a class="wk-tap" href="{{ route('warden-kobo.member.signup') }}">{{ __('wk::accounts.sign_in.new_here') }}</a></p>
    <p class="wk-note">{{ __('wk::accounts.simulated') }}</p>
</div>
