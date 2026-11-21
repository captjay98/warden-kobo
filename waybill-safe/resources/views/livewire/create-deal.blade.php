<div class="wb-split">
    @if ($link === null)
        <div class="wb-split__main">
        <h1>New deal</h1>
        <form id="create-deal-form" class="wb-form" wire:submit="create">
            <div class="wb-field">
                <label for="item">What are you selling?</label>
                <input id="item" type="text" wire:model.live.debounce.300ms="item" maxlength="120" required autocomplete="off">
            </div>
            <div class="wb-two">
                <div class="wb-field">
                    <label for="price">Price (₦)</label>
                    <input id="price" class="wk-mono" type="text" inputmode="decimal" wire:model.live.debounce.300ms="price_naira" required>
                </div>
                <div class="wb-field">
                    <label for="fee">{{ \App\Support\RoleLabel::for('carrier') }} fee (₦)</label>
                    <input id="fee" class="wk-mono" type="text" inputmode="decimal" wire:model.live.debounce.300ms="carrier_fee_naira" required>
                </div>
            </div>
            <div class="wb-field">
                <label for="origin">Hand it to a driver at</label>
                <select id="origin" wire:model.live="origin">
                    @foreach ($parks as $key => $park)
                        <option value="{{ $key }}">{{ $park['name'] }}, {{ $park['city'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="wb-field">
                <label for="destination">Buyer collects at</label>
                <select id="destination" wire:model.live="destination">
                    @foreach ($parks as $key => $park)
                        <option value="{{ $key }}">{{ $park['name'] }}, {{ $park['city'] }}</option>
                    @endforeach
                </select>
            </div>

            <p class="wb-muted" id="route-times">{{ __('outcomes.windows.summary', ['driver' => \App\Support\RoleLabel::inSentence('carrier'), 'dispatch' => \WardenKobo\Escrow\WindowWords::duration($windows->hours('dispatch')), 'transit' => \WardenKobo\Escrow\WindowWords::duration($windows->hours('transit'))]) }}</p>
            <details class="wb-details">
                <summary>{{ __('outcomes.windows.change') }}</summary>
                <div class="wb-field">
                    <label for="dispatch_hours">{{ __('outcomes.windows.dispatch_label') }}</label>
                    <select id="dispatch_hours" wire:model.live="dispatch_hours">
                        @foreach (array_unique([$bounds['dispatch']['min'], ...range(24, $bounds['dispatch']['max'], 24)]) as $h)
                            <option value="{{ $h }}">{{ \WardenKobo\Escrow\WindowWords::duration($h) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="wb-field">
                    <label for="transit_hours">{{ __('outcomes.windows.transit_label') }}</label>
                    <select id="transit_hours" wire:model.live="transit_hours">
                        @foreach (array_unique([$bounds['transit']['min'], ...range(24, $bounds['transit']['max'], 24)]) as $h)
                            <option value="{{ $h }}">{{ \WardenKobo\Escrow\WindowWords::duration($h) }}</option>
                        @endforeach
                    </select>
                </div>
            </details>

            @if ($isMember)
                <div class="wb-field">
                    <label for="driver">{{ \App\Support\RoleLabel::for('carrier') }}</label>
                    <select id="driver" wire:model.live="driver">
                        <option value="">{{ count($drivers) === 0 ? 'No accepted drivers yet' : 'Your default driver' }}</option>
                        @foreach ($drivers as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}{{ $d->is_default ? ' (default)' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <fieldset class="wb-field">
                    <legend>Add a driver by phone</legend>
                    <label for="driver_phone">Their phone number</label>
                    <input id="driver_phone" class="wk-mono" type="tel" inputmode="tel" wire:model="driver_phone" autocomplete="off">
                    <button type="button" class="wb-button wb-button--secondary" wire:click="addDriver">Send invite</button>
                    @if ($notice !== null)
                        <p class="wb-muted" role="status">{{ $notice }}</p>
                    @endif
                    <p class="wb-muted">A driver can be named on a deal only after they accept your invite in their inbox.</p>
                </fieldset>
            @endif

        </form>
        </div>
        <div class="wb-split__side">
            @if ($plan !== null)
                <section class="wb-ticket" aria-label="Where the money goes">
                    <div class="wb-ticket__head"><span class="wb-ticket__title">Where the money goes</span></div>
                    <div class="wb-ticket__body">
                        <x-wk::breakdown :plan="$plan" viewer="seller" />
                        @foreach (\WardenKobo\Escrow\PlainWords::legsFor($plan, 'carrier') as $leg)
                            <p class="wb-muted">{{ \App\Support\RoleLabel::for('carrier') }} gets <span class="wk-mono">{{ \WardenKobo\Money\NairaFormatter::forRole($leg) }}</span></p>
                        @endforeach
                    </div>
                </section>
                <p class="wb-muted">@include('partials.windows', ['windows' => $windows, 'payload' => ['total_minor' => 0, 'locations' => ['destination' => $destination]], 'parks' => $parks, 'viewer' => 'vendor', 'only' => ['pickup']])</p>
            @elseif ($problem !== null)
                <p class="wb-error" role="alert">{{ $problem }}</p>
            @endif

            @if ($error !== null)
                <p class="wb-error" role="alert">{{ $error }}</p>
            @endif
            <button type="submit" form="create-deal-form" class="wb-button">Create deal link</button>
        </div>
    @else
        <div class="wb-split__main">
        <h1>Share the deal link</h1>
        <section class="wb-card">
            <p>Send this link to the buyer in your chat. They see the exact terms and pay into the hold.</p>
            <p class="wk-mono wb-link">{{ $link }}</p>
            <a class="wb-button" href="{{ \App\Deals\ShareMessage::whatsappUrl($link) }}" rel="noopener">
                <x-wk::icon name="message-square" /> Share link
            </a>
            <p class="wb-muted">Deal <span class="wk-mono">WS-{{ $ref }}</span>. The link works once the buyer signs in to this sandbox.</p>
        </section>
        </div>
        <div class="wb-split__side">
            <section class="wb-card" aria-label="What happens next">
                <h2>What happens next</h2>
                <ol class="wb-steps">
                    <li>The buyer opens the link, signs in and sees the exact terms.</li>
                    <li>They pay into the hold. You cannot touch it yet.</li>
                    <li>{{ __('outcomes.windows.dispatch_vendor', ['vendor' => '', 'driver' => \App\Support\RoleLabel::inSentence('carrier'), 'buyer' => \App\Support\RoleLabel::inSentence('buyer'), 'duration' => \WardenKobo\Escrow\WindowWords::duration($windows->hours('dispatch'))]) }}</li>
                </ol>
            </section>
        </div>
    @endif
</div>
