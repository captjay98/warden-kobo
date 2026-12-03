{{-- The judge console (design 12). Structure only: every look comes from the app's CSS. Region ids are the same in both apps. --}}
<div class="wk-console" wire:poll.2s x-data="{ drawer: null, aiCalls: 0, reveal(el) { el?.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); } }" x-effect="if (drawer !== null) { const id = drawer; $nextTick(() => requestAnimationFrame(() => reveal(document.querySelector('#wk-drawer-' + id + ' h2') ?? document.getElementById('wk-drawer-' + id)))); }" x-bind:class="{ 'wk-console--open': drawer !== null }" x-on:wk-ai-activity.window="aiCalls = $event.detail.recent" x-on:keydown.escape.window="drawer = null">
    @php($newRoute = config('warden-kobo.console.new_deal_route'))
    @php($newUrl = $newRoute !== null && \Illuminate\Support\Facades\Route::has($newRoute) ? route($newRoute) : null)
    @php($hasStart = $newUrl !== null && is_array($steps = trans('console.start.steps')))
    @unless ($hasStart)
        <p class="wk-console__mode" role="note">Judge mode</p>
    @endunless
    @if ($hasStart)
        {{-- Judge first run: three plain steps and a link to the app's create screen. Wording and route come from the app. --}}
        <section class="wk-console__start" aria-label="{{ trans('console.start.title') }}" x-data="{ open: {{ $dealId === null ? 'true' : 'false' }} }">
            <div class="wk-console__start-bar">
                <h2>{{ trans('console.start.title') }}</h2>
                <p class="wk-console__mode" role="note">Judge mode</p>
                <a class="wk-console__new" href="{{ $newUrl }}">{{ trans('console.start.new_deal') }}</a>
                <button type="button" class="wk-console__link" x-on:click="open = ! open" x-bind:aria-expanded="open">
                    <span x-text="open ? 'Hide the 3 steps' : 'Show the 3 steps'">{{ $dealId === null ? 'Hide the 3 steps' : 'Show the 3 steps' }}</span>
                </button>
            </div>
            <ol class="wk-console__start-list" x-show="open" @if ($dealId !== null) x-cloak @endif>
                @foreach ($steps as $step)
                    <li class="wk-console__start-step">{{ $step }}</li>
                @endforeach
            </ol>
        </section>
    @endif
    <div class="wk-console__grid">
        <section id="wk-role-view" class="wk-console__role" aria-label="Role view">
            <div class="wk-console__tabs" role="tablist" aria-label="Role">
                @foreach ($roles as $r)
                    <button type="button" role="tab" class="wk-console__tab" aria-selected="{{ $r['key'] === $role ? 'true' : 'false' }}" wire:click="chooseRole('{{ $r['key'] }}')">{{ $r['label'] }}</button>
                @endforeach
            </div>
            @if (count($deals) > 1)
                <label class="wk-console__deal-pick"><span class="sr-only">Deal</span>
                    <select wire:change="chooseDeal($event.target.value)">
                        @foreach ($deals as $d)
                            <option value="{{ $d['ref'] }}" @selected($d['ref'] === $currentRef)>{{ $d['ref'] }} · {{ $d['state'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
            @if ($role === 'resolver' && $state !== null && ! in_array($state, ['disputed_pending_resolution', 'resolved'], true))
                <div class="wk-console__pane"><p class="wk-console__empty">Nothing to decide yet. A deal reaches the resolver when it is disputed. Open the Time Machine and pass a deadline, or reject a delivery, to get one here.</p></div>
            @elseif ($pane !== null)
                <div class="wk-console__pane" wire:key="pane-{{ $role }}-{{ $currentRef }}-{{ $state }}">
                    @livewire($pane['component'], $pane['args'], key('pane-'.$role.'-'.$currentRef.'-'.$state))
                </div>
            @elseif (in_array($state, ['cancelled', 'expired'], true))
                <p class="wk-console__empty">{{ trans('console.closed.'.$state) }}@if ($newUrl !== null) <a href="{{ $newUrl }}">{{ trans('console.start.new_deal') }}</a>@endif</p>
            @else
                <p class="wk-console__empty">No deal yet.@if ($newUrl !== null) <a href="{{ $newUrl }}">{{ trans('console.start.new_deal') }}</a>@else Create one from a role screen.@endif</p>
            @endif
        </section>

        <div class="wk-console__side">
            <section id="wk-deal-state" class="wk-console__panel" aria-label="Deal state">
                <h2>Deal state</h2>
                @if ($state === null)
                    <p>No deal yet.</p>
                @else
                    <p><x-wk::status-chip :kind="in_array($state, ['disputed_pending_resolution'], true) ? 'blocked' : (str_starts_with($state, 'completed') || $state === 'resolved' ? 'done' : 'waiting')" :label="$state" /> <span class="wk-mono">{{ $currentRef }}</span></p>
                    @if ($total !== null)
                        <p>Deal total: <x-wk::money :kobo="$total" /></p>
                    @endif
                    @if ($deadlineLeft !== null)
                        <p>Deadline ({{ $deadlineKind }}): <span class="wk-mono">{{ $deadlineLeft }}</span></p>
                    @endif
                    <x-wk::deal-timeline :events="$events" />
                @endif
            </section>
            <section id="wk-inspector" class="wk-console__panel" aria-label="Warden inspector">
                <h2>Warden inspector</h2>
                @if ($inspection === null)
                    <p>Nothing to inspect yet.</p>
                @else
                    <x-wk::warden-inspector :inspection="$inspection" :origin="$inspection['origin']" />
                @endif
            </section>
            <section id="wk-ledger-tape" class="wk-console__panel" aria-label="Ledger tape">
                <details class="wk-console__disclosure"{{ $tapeOpen ? ' open' : '' }} x-on:toggle="$wire.tapeOpen = $el.open">
                    <summary><h2>Ledger tape <span class="wk-console__count">({{ count($tape) }} {{ count($tape) === 1 ? 'row' : 'rows' }})</span></h2></summary>
                    <x-wk::ledger-tape :rows="$tape" />
                </details>
            </section>
        </div>
    </div>

    @if ($notice !== null)
        <p class="wk-console__notice" role="alert">{{ $notice }}</p>
    @endif

    @if ($dealId !== null)
        {{-- R19.5, R7.4: the codes the buyer revealed in this tab, kept in memory only. A reload, or any state other than "arrived", clears them. --}}
        <p id="wk-codes-note" class="wk-console__codes" x-data x-show="$store.wkCodes && $store.wkCodes.get({{ $dealId }})" x-cloak>
            Buyer's codes, shown in this browser tab only:
            <span>Release <b class="wk-mono" x-text="$store.wkCodes.get({{ $dealId }})?.release"></b></span>
            <span>Reject <b class="wk-mono" x-text="$store.wkCodes.get({{ $dealId }})?.reject"></b></span>
        </p>
    @endif

    <nav id="wk-drawer-bar" class="wk-console__bar" aria-label="Drawers">
        <button type="button" class="wk-console__drawer-button" x-bind:aria-expanded="drawer === 'sms'" x-on:click="drawer = drawer === 'sms' ? null : 'sms'; $wire.openSms()">SMS inbox</button>
        <button type="button" class="wk-console__drawer-button" x-bind:aria-expanded="drawer === 'time'" x-on:click="drawer = drawer === 'time' ? null : 'time'">Time Machine</button>
        <button type="button" class="wk-console__drawer-button" aria-pressed="{{ $showUsd ? 'true' : 'false' }}" wire:click="toggleUsd">{{ $showUsd ? 'Hide dollars' : 'Show dollars' }}</button>
        @if (config('warden-kobo.connect.path') !== null)
            <button type="button" class="wk-console__drawer-button" x-bind:aria-expanded="drawer === 'connect'" x-on:click="drawer = drawer === 'connect' ? null : 'connect'">Connect your own AI</button>
            <button type="button" class="wk-console__drawer-button" x-bind:aria-expanded="drawer === 'activity'" x-on:click="drawer = drawer === 'activity' ? null : 'activity'">AI activity <span class="wk-console__badge" x-text="aiCalls" aria-label="calls in the last minute">0</span></button>
        @endif
        @if (app()->bound(\WardenKobo\Demo\BreakItAdapter::class))
            <button type="button" class="wk-console__drawer-button" x-bind:aria-expanded="drawer === 'breakit'" x-on:click="drawer = drawer === 'breakit' ? null : 'breakit'; if (drawer === 'breakit') Livewire.dispatch('wk-heist-open')">Break It</button>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('warden-kobo.ops.overview'))
            <a class="wk-console__drawer-button" href="{{ route('warden-kobo.ops.overview') }}">Ops panel</a>
        @endif
        <p class="wk-console__fx">{{ \WardenKobo\Money\Fx::LABEL }}</p>
    </nav>

    <section id="wk-drawer-sms" class="wk-console__drawer" x-show="drawer === 'sms'" x-cloak x-transition:enter="wk-d-enter" x-transition:enter-start="wk-d-from" x-transition:leave="wk-d-leave" x-transition:leave-end="wk-d-from" aria-label="SMS inbox">
        <button type="button" class="wk-console__close" x-on:click="drawer = null">Close</button>
        <h2>SMS inbox</h2>
        @forelse ($sms as $m)
            <p><span class="wk-mono">{{ $m->to_role }}</span> {{ $m->delivered_at === null ? '(queued)' : '' }} {{ $m->body }}</p>
        @empty
            <p>No messages yet.</p>
        @endforelse
    </section>
    <section id="wk-drawer-time" class="wk-console__drawer" x-show="drawer === 'time'" x-cloak x-transition:enter="wk-d-enter" x-transition:enter-start="wk-d-from" x-transition:leave="wk-d-leave" x-transition:leave-end="wk-d-from" aria-label="Time Machine">
        <button type="button" class="wk-console__close" x-on:click="drawer = null">Close</button>
        <h2>Time Machine</h2>
        <p>This workspace's clock is {{ $clockOffsetHours }} hours ahead.</p>
        @foreach ([24, 48, 72] as $h)
            <button type="button" class="wk-console__drawer-button" wire:click="advance({{ $h }})">+{{ $h }}h</button>
        @endforeach
    </section>
    @if (config('warden-kobo.connect.path') !== null)
        <section id="wk-drawer-connect" class="wk-console__drawer" x-show="drawer === 'connect'" x-cloak x-transition:enter="wk-d-enter" x-transition:enter-start="wk-d-from" x-transition:leave="wk-d-leave" x-transition:leave-end="wk-d-from" aria-label="Connect your own AI">
        <button type="button" class="wk-console__close" x-on:click="drawer = null">Close</button>
            <livewire:wk-connect-ai key="connect" />
        </section>
        <section id="wk-drawer-activity" class="wk-console__drawer" x-show="drawer === 'activity'" x-cloak x-transition:enter="wk-d-enter" x-transition:enter-start="wk-d-from" x-transition:leave="wk-d-leave" x-transition:leave-end="wk-d-from" aria-label="AI activity">
        <button type="button" class="wk-console__close" x-on:click="drawer = null">Close</button>
            <livewire:wk-ai-activity key="activity" />
        </section>
    @endif
    @if (app()->bound(\WardenKobo\Demo\BreakItAdapter::class))
        <section id="wk-drawer-breakit" class="wk-console__drawer" x-show="drawer === 'breakit'" x-cloak x-transition:enter="wk-d-enter" x-transition:enter-start="wk-d-from" x-transition:leave="wk-d-leave" x-transition:leave-end="wk-d-from" aria-label="Break It">
        <button type="button" class="wk-console__close" x-on:click="drawer = null">Close</button>
            <livewire:wk-break-it key="breakit" />
        </section>
    @endif
    @if ($dealId !== null)
        <livewire:wk-console-state :deal-id="$dealId" :key="'state-'.$dealId" />
    @endif
</div>
