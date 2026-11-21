<div class="wk-account">
    <x-wk::account-head :title="__('wk::accounts.profile.title')" :lead="trans()->has('accounts.lead.profile') ? __('accounts.lead.profile') : __('wk::accounts.lead.profile')" />
    <section class="wk-account__section" aria-labelledby="pf-payout">
        <h2 id="pf-payout">{{ __('wk::accounts.profile.payout') }}</h2>
        <p>{{ $masked ?? __('wk::accounts.profile.none') }}</p>
    </section>
    <form wire:submit="save" class="wk-form">
        <div class="wk-field">
            <label for="pf-bank">{{ __('wk::accounts.profile.bank') }}</label>
            <input id="pf-bank" type="text" wire:model="bank" required>
            @error('bank') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <div class="wk-field">
            <label for="pf-number">{{ __('wk::accounts.profile.number') }}</label>
            <input id="pf-number" type="text" wire:model="number" inputmode="numeric" autocomplete="off" maxlength="10" required>
            @error('number') <p class="wk-error" role="alert">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="wk-button">{{ __('wk::accounts.profile.submit') }}</button>
        @if ($saved) <p role="status" data-wk-success>{{ __('wk::accounts.profile.saved') }}</p> @endif
    </form>

    @if (config('warden-kobo.connect.ability'))
        {{-- R29: a member's own AI. The same C4 and C5 components as the judge console; both show only this member's own data. --}}
        <section class="wk-account__ai" aria-label="{{ __('wk::accounts.profile.own_ai') }}" x-data="{ open: false }">
            <button type="button" class="wk-console__link" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-controls="wk-account-ai">{{ __('wk::accounts.profile.own_ai') }}</button>
            <div id="wk-account-ai" x-show="open" x-cloak>
                <p>{{ __('wk::accounts.profile.own_ai_intro') }}</p>
                @livewire('wk-connect-ai')
                @livewire('wk-ai-activity')
            </div>
        </section>
    @endif
</div>
