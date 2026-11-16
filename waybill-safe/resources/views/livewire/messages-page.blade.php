<div class="wb-stack">
    <h1>{{ __('accounts.inbox.title') }}</h1>
    <x-wk::inbox :messages="$messages" :has-more="$hasMore" />
    @if ($hasMore)
        <button type="button" class="wb-button wb-button--secondary" wire:click="older">{{ __('wk::deals.older') }}</button>
    @endif
</div>
