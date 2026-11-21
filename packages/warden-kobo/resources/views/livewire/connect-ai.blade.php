{{-- Connect your own AI (design 19.13). Structure only. The token below comes from the in-memory wkToken store, never from the server's HTML. --}}
<div class="wk-connect" x-data>
    <h2>Connect your own AI</h2>
    <p><b>Your AI can draft. Only you can approve. Only Warden can pay.</b></p>
    @if ($note !== '')<p>{{ $note }}</p>@endif
    <p>Endpoint: <span class="wk-mono wk-connect__url">{{ $url }}</span></p>

    <form wire:submit="generate" class="wk-connect__form">
        <label for="wk-connection-name">Name this connection</label>
        <input id="wk-connection-name" type="text" wire:model="name" maxlength="80" autocomplete="off">
        <button type="submit" class="wk-console__drawer-button">Generate token</button>
        <button type="button" class="wk-console__drawer-button" wire:click="regenerate">Regenerate token</button>
        <button type="button" class="wk-console__drawer-button" wire:click="revoke">Revoke token</button>
    </form>
    @if ($notice !== null)<p role="status" class="wk-connect__notice">{{ $notice }}</p>@endif

    <div class="wk-connect__token" x-show="$store.wkToken && $store.wkToken.value" x-cloak aria-live="polite">
        <p>Your token, shown once. Copy it now: a reload hides it.</p>
        <p class="wk-mono wk-connect__secret" x-text="$store.wkToken.value"></p>
        <p class="wk-mono wk-connect__export" x-text="'export WK_MCP_TOKEN=\'' + $store.wkToken.value + '\''"></p>
        @if ($expires !== null)<p>Expires {{ $expires }}</p>@endif
    </div>
    @if ($expires !== null)<p class="sr-only">Expires {{ $expires }}</p>@endif

    <div class="wk-connect__tabs" x-data="{ tab: 'kiro' }">
        <div role="tablist" aria-label="Client" class="wk-connect__tablist">
            <button type="button" role="tab" class="wk-console__drawer-button" x-bind:aria-selected="tab === 'kiro'" x-on:click="tab = 'kiro'">Kiro</button>
            <button type="button" role="tab" class="wk-console__drawer-button" x-bind:aria-selected="tab === 'claude'" x-on:click="tab = 'claude'">Claude Code</button>
            <button type="button" role="tab" class="wk-console__drawer-button" x-bind:aria-selected="tab === 'generic'" x-on:click="tab = 'generic'">Any MCP client</button>
        </div>
        <div x-show="tab === 'kiro'" x-transition:enter="wk-t-enter" x-transition:enter-start="wk-t-from">
            <p>Put this in <span class="wk-mono">.kiro/settings/mcp.json</span> and start Kiro with <span class="wk-mono">WK_MCP_TOKEN</span> set.</p>
            <pre class="wk-connect__code"><code>{{ $kiro }}</code></pre>
            <button type="button" class="wk-console__drawer-button" x-on:click="navigator.clipboard?.writeText($el.previousElementSibling.innerText)">Copy</button>
        </div>
        <div x-show="tab === 'claude'" x-cloak x-transition:enter="wk-t-enter" x-transition:enter-start="wk-t-from">
            <pre class="wk-connect__code"><code>{{ $claude }}</code></pre>
            <button type="button" class="wk-console__drawer-button" x-on:click="navigator.clipboard?.writeText($el.previousElementSibling.innerText)">Copy</button>
        </div>
        <div x-show="tab === 'generic'" x-cloak x-transition:enter="wk-t-enter" x-transition:enter-start="wk-t-from">
            <pre class="wk-connect__code"><code>{{ $generic }}</code></pre>
            <button type="button" class="wk-console__drawer-button" x-on:click="navigator.clipboard?.writeText($el.previousElementSibling.innerText)">Copy</button>
        </div>
    </div>
</div>
