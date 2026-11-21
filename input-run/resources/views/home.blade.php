@extends('layouts.marketing')
@section('content')
    @php
        use App\Support\RoleLabel;
        $p = [
            'farmer' => RoleLabel::inSentence('approver'),
            'mill' => RoleLabel::inSentence('seller'),
            'driver' => RoleLabel::inSentence('carrier'),
            'agent' => RoleLabel::inSentence('proposer'),
            'origin' => RoleLabel::inSentence('origin'),
            'resolver' => RoleLabel::inSentence('resolver'),
            'mill_label' => RoleLabel::for('seller'),
            'driver_label' => RoleLabel::for('carrier'),
            'catalog' => config('inputrun.catalog_label'),
        ];
        // The catalog's mills by city ("Kano, Ibadan and Jos"), read from the sample catalog the app seeds.
        $cities = array_column((new ReflectionClassConstant(\App\Catalog\SampleSeeder::class, 'SUPPLIERS'))->getValue(), 'city');
        $p['cities'] = count($cities) > 1 ? implode(', ', array_slice($cities, 0, -1)).' and '.end($cities) : implode('', $cities);
        // The local section's card: the sample catalog's mills, their city and what they sell (no prices), labelled.
        $mills = array_map(fn (array $m): array => ['name' => $m['name'], 'city' => $m['city'], 'items' => array_column($m['items'], 0)], (new ReflectionClassConstant(\App\Catalog\SampleSeeder::class, 'SUPPLIERS'))->getValue());
        // Real screenshots (sandbox data), webp in public/images/landing; the sizes are the files' own (MarketingLandingTest checks them).
        $size = [
            'hero-phone' => [416, 900], 'agent-activity' => [1600, 371],
            'screen-approve' => [416, 900], 'screen-hold' => [416, 900], 'screen-dispatch' => [416, 900], 'screen-gate' => [416, 900], 'screen-split' => [416, 900],
            'heist-board' => [1600, 853], 'sandbox-console' => [1600, 1000],
        ];
        $img = fn (string $name, string $alt, bool $lazy = true): string => sprintf(
            '<img src="/images/landing/%s.webp" width="%d" height="%d" alt="%s"%s decoding="async">',
            $name, $size[$name][0], $size[$name][1], e($alt), $lazy ? ' loading="lazy"' : ' fetchpriority="high"',
        );
    @endphp

    {{-- 1. Hero: h1, the plain sub-line, two buttons, the micro-line; ONLY the farmer's chat on a phone. --}}
    <section id="order" class="ir-v4-hero" aria-labelledby="order-title">
        <div class="wrap ir-m-wrap ir-v4-hero__in">
            <div class="ir-v4-hero__copy ir-m-enter">
                <h1 id="order-title">{{ __('landing.title') }}</h1>
                <p class="ir-v4-hero__sub">{{ __('landing.lede', $p) }}</p>
                <div class="ir-m-actions">
                    <a class="ir-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="ir-button ir-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
                </div>
                <p class="ir-v4-micro">{{ __('landing.micro', $p) }}</p>
            </div>
            <div class="ir-v4-hero__art ir-m-enter ir-m-enter--late">
                <p class="ir-v4-tag">{{ __('landing.shot_label') }}</p>
                <div class="ir-v4-phone">{!! $img('hero-phone', __('landing.phone_alt'), false) !!}</div>
            </div>
        </div>
    </section>

    {{-- 2. The promise: the trip as a route, depot to farm gate. --}}
    <section id="promise" class="ir-v4" aria-labelledby="promise-title">
        <div class="wrap ir-m-wrap">
            <h2 id="promise-title" class="ir-v4-h2">{{ __('landing.promise.title') }}</h2>
            <ol class="ir-v4-route" aria-label="{{ __('landing.promise.label') }}">
                @foreach (__('landing.promise.stops') as $stop)
                    <li class="ir-v4-stop">
                        <span class="ir-v4-stop__pin" aria-hidden="true"><x-wk::icon :name="$stop['icon']" /></span>
                        <p class="ir-v4-kicker">{{ $stop['where'] }} · {{ RoleLabel::for($stop['role']) }}</p>
                        <h3>{{ $stop['title'] }}</h3>
                        <p>{{ $stop['body'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 3. The agent: what it can and cannot do, beside the AI activity feed. --}}
    <section id="agent" class="ir-v4 ir-v4--tint" aria-labelledby="agent-title">
        <div class="wrap ir-m-wrap ir-v4-pair">
            <div class="ir-v4-head">
                <h2 id="agent-title" class="ir-v4-h2">{{ __('landing.agent.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.agent.lede') }}</p>
            </div>
            <div class="ir-v4-lists">
                <div class="ir-v4-list">
                    <h3><x-wk::icon name="circle-check" />{{ __('landing.agent.can_title') }}</h3>
                    <ul>
                        @foreach (__('landing.agent.can') as $i => $line)
                            <li>{{ __("landing.agent.can.{$i}", $p) }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="ir-v4-list ir-v4-list--no">
                    <h3><x-wk::icon name="x" />{{ __('landing.agent.cannot_title') }}</h3>
                    <ul>
                        @foreach (__('landing.agent.cannot') as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
                <p class="ir-v4-note">{{ __('landing.agent.activity') }}</p>
            </div>
            <div class="ir-v4-pair__art"><div class="ir-v4-shot">{!! $img('agent-activity', __('landing.agent.alt')) !!}</div></div>
        </div>
    </section>

    {{-- 4. How InputRun works: four numbered steps. --}}
    <section id="flow" class="ir-v4" aria-labelledby="flow-title">
        <div class="wrap ir-m-wrap">
            <div class="ir-v4-head">
                <h2 id="flow-title" class="ir-v4-h2">{{ __('landing.flow.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.flow.lede') }}</p>
            </div>
            <ol class="ir-v4-steps">
                @foreach (__('landing.flow.steps') as $i => $step)
                    <li class="ir-v-step">
                        <span class="ir-v-num" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div>
                            <h3>{{ $step['title'] }}</h3>
                            <p>{{ __("landing.flow.steps.{$i}.body", $p) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 5. What you pay and who gets it: the outcomes in general terms, beside the page's one worked example. --}}
    <section id="payout" class="ir-v4 ir-v4--tint" aria-labelledby="payout-title">
        <div class="wrap ir-m-wrap ir-v4-pair">
            <div class="ir-v4-head">
                <h2 id="payout-title" class="ir-v4-h2">{{ __('landing.payout.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.payout.lede') }}</p>
            </div>
            <div class="ir-v4-rows">
                @foreach (__('landing.payout.outcomes') as $row)
                    <div><h3><span class="ir-v4-icon"><x-wk::icon :name="$row['icon']" /></span>{{ $row['title'] }}</h3><p>{{ $row['body'] }}</p></div>
                @endforeach
                <p class="ir-m-quiet"><a href="{{ url('/about') }}#money">{{ __('landing.payout.details') }}</a></p>
            </div>
            <div class="ir-v4-pair__art">
                <div class="ir-v4-example" data-example>
                    <p class="ir-v4-example__label">{{ __('landing.payout.example.label', $p) }}</p>
                    <div class="ir-v4-example__group">
                        <h3>{{ __('landing.payout.example.held_title') }}</h3>
                        <dl>
                            @foreach (__('landing.payout.example.held') as [$label, $amount])
                                <div><dt>{{ $label }}</dt><dd class="wk-mono">{{ $amount }}</dd></div>
                            @endforeach
                            <div class="ir-v4-example__total"><dt>{{ __('landing.payout.example.held_total.0') }}</dt><dd class="wk-mono">{{ __('landing.payout.example.held_total.1') }}</dd></div>
                        </dl>
                    </div>
                    <div class="ir-v4-example__split">
                        @foreach (['release', 'reject'] as $outcome)
                            <div class="ir-v4-example__group">
                                <h3><span class="wk-chip wk-chip--{{ $outcome === 'release' ? 'done' : 'reject' }}"><x-wk::icon :name="$outcome === 'release' ? 'circle-check' : 'x'" />{{ __("landing.payout.example.{$outcome}_title") }}</span></h3>
                                <dl>
                                    @foreach (__("landing.payout.example.{$outcome}") as $i => [$label, $amount])
                                        <div><dt>{{ __("landing.payout.example.{$outcome}.{$i}.0", $p) }}</dt><dd class="wk-mono">{{ $amount }}</dd></div>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </div><!-- /example -->
            </div>
        </div>
    </section>

    {{-- 6. What it does: five real screens. --}}
    <section id="screens" class="ir-v4" aria-labelledby="screens-title">
        <div class="wrap ir-m-wrap">
            <h2 id="screens-title" class="ir-v4-h2 ir-v4-h2--gap">{{ __('landing.screens.title') }}</h2>
            <ul class="ir-v4-cards">
                @foreach (__('landing.screens.cards') as $card)
                    <li class="ir-v4-card{{ $card['phone'] ? ' ir-v4-card--phone' : ' ir-v4-card--wide' }}">
                        <div class="ir-v4-card__media"><div class="{{ $card['phone'] ? 'ir-v4-phone' : 'ir-v4-shot' }}">{!! $img($card['img'], $card['alt']) !!}</div></div>
                        <h3>{{ $card['title'] }}</h3>
                        <p>{{ $card['body'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 7. The six roles, labels from config/roles.php. --}}
    <section id="people" class="ir-v4 ir-v4--tint" aria-labelledby="people-title">
        <div class="wrap ir-m-wrap">
            <div class="ir-v4-head">
                <h2 id="people-title" class="ir-v4-h2">{{ __('landing.people.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.people.lede') }}</p>
            </div>
            <ul class="ir-v4-roles">
                @foreach (__('landing.people.cards') as $card)
                    <li class="ir-v4-role">
                        <span class="ir-v4-icon"><x-wk::icon :name="$card['icon']" /></span>
                        <h3>{{ implode(' and ', array_map(fn (string $r): string => RoleLabel::for($r), $card['roles'])) }}</h3>
                        <p>{{ $card['body'] }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="ir-v4-note"><x-wk::icon name="lock" />{{ __('landing.people.payout') }}</p>
        </div>
    </section>

    {{-- 8. Local fit: four rows beside the order card. --}}
    <section id="local" class="ir-v4" aria-labelledby="local-title">
        <div class="wrap ir-m-wrap ir-v4-pair">
            <div class="ir-v4-head">
                <h2 id="local-title" class="ir-v4-h2">{{ __('landing.local.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.local.lede') }}</p>
            </div>
            <div class="ir-v4-rows">
                @foreach (__('landing.local.rows') as $i => $row)
                    <div><h3>{{ __("landing.local.rows.{$i}.title", $p) }}</h3><p>{{ __("landing.local.rows.{$i}.body", $p) }}</p></div>
                @endforeach
            </div>
            <div class="ir-v4-pair__art">
                <div class="ir-v4-catalog" data-catalog>
                    <p class="ir-v4-example__label">{{ $p['catalog'] }}</p>
                    <ul>
                        @foreach ($mills as $mill)
                            <li>
                                <p class="ir-v4-catalog__mill"><b>{{ $mill['name'] }}</b><span class="ir-v4-kicker">{{ $mill['city'] }}</span></p>
                                <p>{{ implode(' · ', $mill['items']) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <p class="ir-v4-catalog__foot">{{ __('landing.local.catalog_foot') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- 9. Safety, two screens: the five checks beside a live checks card; Connect your own AI and the honesty block. --}}
    <section id="checks" class="ir-v4 ir-v4--tint" aria-labelledby="checks-title">
        <div class="wrap ir-m-wrap">
            <div class="ir-v4-pair">
                <div class="ir-v4-head">
                    <h2 id="checks-title" class="ir-v4-h2">{{ __('landing.checks.title') }}</h2>
                    <p class="ir-v4-lede">{{ __('landing.checks.lede') }}</p>
                </div>
                <div class="ir-v4-rows">
                    @foreach (__('landing.checks.rows') as $row)
                        <div><h3><span class="ir-v4-icon"><x-wk::icon :name="$row['icon']" /></span>{{ $row['title'] }}</h3><p>{{ $row['body'] }}</p></div>
                    @endforeach
                </div>
                <div class="ir-v4-pair__art">
                    <div class="ir-v4-checks">
                        <p class="ir-v4-kicker">{{ __('landing.checks.card_title') }}</p>
                        <ul>
                            @foreach (__('landing.checks.list') as $check)
                                <li class="ir-v4-check"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ $check }}</span></li>
                            @endforeach
                        </ul>
                        <p class="ir-v4-checks__fail"><x-wk::icon name="shield-alert" />{{ __('landing.checks.card_fail') }}</p>
                    </div>
                </div>
            </div>
            <div class="ir-v4-limits">
                <div class="ir-v4-ai">
                    <p class="ir-v4-kicker">{{ __('landing.checks.ai_title') }}</p>
                    <h3 class="ir-v4-tagline">{{ __('landing.checks.motto') }}</h3>
                    <p>{{ __('landing.checks.ai_body') }}</p>
                </div>
                <div class="ir-v4-honesty">
                    <h3><x-wk::icon name="shield-alert" />{{ __('landing.checks.limits_title') }}</h3>
                    <ul>
                        @foreach (__('landing.checks.limits') as $i => $line)
                            <li>{{ __("landing.checks.limits.{$i}", $p) }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 10. The heist: the dark band and the page's one dare. --}}
    <section id="heist" class="ir-v4 ir-v4--board" aria-labelledby="heist-title">
        <div class="wrap ir-m-wrap ir-v4-pair">
            <div class="ir-v4-head">
                <h2 id="heist-title" class="ir-v4-h2">{{ __('landing.rob.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.rob.lede') }}</p>
            </div>
            <div class="ir-v4-heist">
                <p class="ir-v-total wk-mono" data-heist-total aria-live="off">{{ __('landing.rob.total_fallback') }}</p>
                <ul class="ir-v4-moves" aria-label="{{ __('landing.rob.moves_label') }}">
                    @foreach (__('landing.rob.moves') as $key => $body)
                        <li><b>{{ __("wk::heist.moves.{$key}") }}:</b> {{ $body }}</li>
                    @endforeach
                </ul>
                <p class="ir-v4-more">{{ __('landing.rob.more', ['guess' => __('wk::heist.moves.guess_code'), 'edit' => __('wk::heist.moves.edit_payload'), 'fee' => __('wk::heist.moves.fee_at_door')]) }}</p>
                <p class="ir-v4-result"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ __('landing.rob.held') }}</span> {{ __('landing.rob.result') }}</p>
                <a class="ir-button ir-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
            </div>
            <div class="ir-v4-pair__art"><div class="ir-v4-shot">{!! $img('heist-board', __('landing.rob.alt')) !!}</div></div>
        </div>
    </section>

    {{-- 11. The judge sandbox: the one place for judge words and the console screenshot. --}}
    <section id="sandbox" class="ir-v4" aria-labelledby="sandbox-title">
        <div class="wrap ir-m-wrap ir-v4-pair">
            <div class="ir-v4-head">
                <h2 id="sandbox-title" class="ir-v4-h2">{{ __('landing.sandbox.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.sandbox.lede') }}</p>
            </div>
            <div class="ir-v4-rows">
                @foreach (__('landing.sandbox.rows') as $i => $row)
                    <div><h3><span class="ir-v4-icon"><x-wk::icon :name="$row['icon']" /></span>{{ $row['title'] }}</h3><p>{{ __("landing.sandbox.rows.{$i}.body", $p) }}</p></div>
                @endforeach
                <p class="ir-v4-micro">{{ __('landing.sandbox.dollars') }}</p>
            </div>
            <div class="ir-v4-pair__art">
                <p class="ir-v4-tag">{{ __('landing.shot_label') }}</p>
                <div class="ir-v4-shot">{!! $img('sandbox-console', __('landing.sandbox.alt')) !!}</div>
            </div>
        </div>
    </section>

    {{-- 12. The close. --}}
    <section id="begin" class="ir-v4 ir-v4--close" aria-labelledby="begin-title">
        <div class="wrap ir-m-wrap ir-v4-close">
            <h2 id="begin-title" class="ir-v4-h2">{{ __('landing.start.title') }}</h2>
            <p class="ir-v4-lede">{{ __('landing.start.lede') }}</p>
            <div class="ir-m-actions">
                <a class="ir-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                <a class="ir-button ir-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
            </div>
            <p class="ir-v4-micro">{{ __('landing.start.micro') }}</p>
        </div>
    </section>
@endsection
