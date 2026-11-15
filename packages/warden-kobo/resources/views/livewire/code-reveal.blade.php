<div class="wk-code-reveal">
    <p class="wk-code-reveal__inspect">Inspect the goods before you give a code.</p>
    <x-wk::next-step :step="$step" :now="$now" />
    @if ($issued)
        <button type="button" class="wk-button" wire:click="getNewCodes">Get new codes</button>
    @else
        <button type="button" class="wk-button" wire:click="reveal">Show my codes</button>
    @endif
</div>
