<div class="ir-stack ir-primary">
    <h1>{{ __('accounts.inbox.title') }}</h1>
    <x-wk::inbox :messages="$messages" :has-more="$hasMore" />
    @if ($hasMore)
        <button type="button" class="ir-button ir-button--secondary" wire:click="older">{{ __('wk::deals.older') }}</button>
    @endif
</div>
