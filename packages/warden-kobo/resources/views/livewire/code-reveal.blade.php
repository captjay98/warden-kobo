<div class="wk-code-reveal">
    <x-wk::next-step :step="$step" :now="$now" />
    @if ($issued)
        {{-- Secondary: it cancels the codes the buyer already has. --}}
        <button type="button" class="wk-button wk-button--secondary" wire:click="getNewCodes">Get new codes (the old ones stop working)</button>
    @else
        <button type="button" class="wk-button" wire:click="reveal">Show my codes</button>
    @endif
</div>
