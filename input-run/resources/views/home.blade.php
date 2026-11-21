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
            'hero-phone' => [780, 1688], 'agent-activity' => [1600, 371],
            'screen-approve' => [780, 1688], 'screen-gate' => [416, 900], 'screen-split' => [416, 900],
            'heist-board' => [1600, 853],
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
                <div class="ir-v4-phone">{!! $img('hero-phone', __('landing.phone_alt'), false) !!}</div>
            </div>
        </div>
    </section>

    {{-- 2. The promise: the trip as a route, depot to farm gate. --}}
    <section id="promise" class="ir-v4 ir-v5 ir-pol" aria-labelledby="promise-title">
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
            <div class="ir-v5-strip" aria-label="{{ __('landing.strip.title') }}">
                @foreach (__('landing.strip.facts') as $n => $fact)
                    <p><b>{{ __("landing.strip.facts.{$n}.title", $p) }}</b><span>{{ __("landing.strip.facts.{$n}.body", $p) }}</span></p>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 3. The agent: what it can and cannot do as two equal panels, the AI activity feed framed beside them, Connect your own AI as a separate sub-block. --}}
    <section id="agent" class="ir-v4 ir-v4--tint ir-v5 ir-pol" aria-labelledby="agent-title">
        <div class="wrap ir-m-wrap">
            <div class="ir-v4-head">
                <h2 id="agent-title" class="ir-v4-h2">{{ __('landing.agent.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.agent.lede') }}</p>
            </div>
            <div class="ir-pol-agent">
                <div class="ir-pol-panels">
                    <div class="ir-v4-list">
                        <h3><span class="ir-pol-mark"><x-wk::icon name="circle-check" /></span>{{ __('landing.agent.can_title') }}</h3>
                        <ul>
                            @foreach (__('landing.agent.can') as $i => $line)
                                <li>{{ __("landing.agent.can.{$i}", $p) }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="ir-v4-list ir-v4-list--no">
                        <h3><span class="ir-pol-mark"><x-wk::icon name="x" /></span>{{ __('landing.agent.cannot_title') }}</h3>
                        <ul>
                            @foreach (__('landing.agent.cannot') as $line)
                                <li>{{ $line }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <figure class="ir-pol-figure">
                    <div class="ir-v4-shot">{!! $img('agent-activity', __('landing.agent.alt')) !!}</div>
                    <figcaption class="ir-v4-note">{{ __('landing.agent.activity') }}</figcaption>
                </figure>
            </div>
            <div class="ir-pol-connect">
                <p class="ir-v4-kicker">{{ __('landing.agent.ai_title') }}</p>
                <h3 class="ir-v4-tagline">{{ __('landing.agent.motto') }}</h3>
                <p>{{ __('landing.agent.ai_body') }}</p>
                <a class="ir-pol-link" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.agent.ai_link') }}</a>
            </div>
        </div>
    </section>

    {{-- 4. How InputRun works, with what you pay and who gets it as the last step's picture: one labelled Example. --}}
    <section id="flow" class="ir-v4 ir-v5 ir-pol" aria-labelledby="flow-title">
        <div class="wrap ir-m-wrap ir-v4-pair">
            <div class="ir-v4-head">
                <h2 id="flow-title" class="ir-v4-h2">{{ __('landing.flow.title') }}</h2>
                <p class="ir-v4-lede">{{ __('landing.flow.lede') }}</p>
            </div>
            <ol class="ir-v4-steps ir-v5-steps">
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
            <div class="ir-v4-pair__art">
                <div class="ir-v4-example" data-example>
                    <p class="ir-v4-example__label">{{ __('landing.flow.example.label', $p) }}</p>
                    <div class="ir-v4-example__group">
                        <h3>{{ __('landing.flow.example.held_title') }}</h3>
                        <dl>
                            @foreach (__('landing.flow.example.held') as [$label, $amount])
                                <div><dt>{{ $label }}</dt><dd class="wk-mono">{{ $amount }}</dd></div>
                            @endforeach
                            <div class="ir-v4-example__total"><dt>{{ __('landing.flow.example.held_total.0') }}</dt><dd class="wk-mono">{{ __('landing.flow.example.held_total.1') }}</dd></div>
                        </dl>
                    </div>
                    <div class="ir-v4-example__split">
                        @foreach (['release', 'reject'] as $outcome)
                            <div class="ir-v4-example__group">
                                <h3><span class="wk-chip wk-chip--{{ $outcome === 'release' ? 'done' : 'reject' }}"><x-wk::icon :name="$outcome === 'release' ? 'circle-check' : 'x'" />{{ __("landing.flow.example.{$outcome}_title") }}</span></h3>
                                <dl>
                                    @foreach (__("landing.flow.example.{$outcome}") as $i => [$label, $amount])
                                        <div><dt>{{ __("landing.flow.example.{$outcome}.{$i}.0", $p) }}</dt><dd class="wk-mono">{{ $amount }}</dd></div>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </div><!-- /example -->
                <p class="ir-m-quiet"><a href="{{ url('/about') }}#money">{{ __('landing.flow.details') }}</a></p>
            </div>
        </div>
    </section>

    {{-- 5. What it does on every order: three cards on one screen; the screenshot opens on tap on a phone. --}}
    <section id="screens" class="ir-v4 ir-v5 ir-pol" aria-labelledby="screens-title">
        <div class="wrap ir-m-wrap">
            <h2 id="screens-title" class="ir-v4-h2 ir-v4-h2--gap">{{ __('landing.screens.title') }}</h2>
            <ul class="ir-v4-cards ir-v5-cards">
                @foreach (__('landing.screens.cards') as $card)
                    <li class="ir-v4-card ir-v4-card--phone">
                        <h3>{{ $card['title'] }}</h3>
                        <p>{{ $card['body'] }}</p>
                        <details class="ir-v5-shot">
                            <summary>{{ __('landing.screens.see') }}</summary>
                            <div class="ir-v4-card__media"><div class="ir-v4-phone">{!! $img($card['img'], $card['alt']) !!}</div></div>
                        </details>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 9. Safety: one lead line, the swapped-payee callout and the five-check panel as one composition; the honesty block under it. --}}
    <section id="checks" class="ir-v4 ir-v4--tint ir-v5 ir-pol" aria-labelledby="checks-title">
        <div class="wrap ir-m-wrap">
            <div class="ir-pol-checks">
                <div class="ir-pol-checks__copy">
                    <h2 id="checks-title" class="ir-v4-h2">{{ __('landing.checks.title') }}</h2>
                    <p class="ir-v4-lede">{{ __('landing.checks.lede') }}</p>
                    <div class="ir-pol-callout">
                        <span class="ir-v4-icon"><x-wk::icon :name="__('landing.checks.rows.1.icon')" /></span>
                        <div><h3>{{ __('landing.checks.rows.1.title') }}</h3><p>{{ __('landing.checks.rows.1.body') }}</p></div>
                    </div>
                </div>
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
            <aside class="ir-pol-limits" aria-labelledby="limits-title">
                <h3 id="limits-title"><x-wk::icon name="shield-alert" />{{ __('landing.checks.limits_title') }}</h3>
                <ul>
                    @foreach (__('landing.checks.limits') as $i => $line)
                        <li>{{ __("landing.checks.limits.{$i}", $p) }}</li>
                    @endforeach
                </ul>
            </aside>
        </div>
    </section>

    {{-- 10. The heist: the live counter is the hero number; five attacks as a list; the Held result as a callout; the board framed. --}}
    <section id="heist" class="ir-v4 ir-v4--board ir-v5 ir-pol" aria-labelledby="heist-title">
        <div class="wrap ir-m-wrap ir-pol-heist">
            <div class="ir-pol-heist__copy">
                <h2 id="heist-title" class="ir-v4-h2">{{ __('landing.rob.title') }}</h2>
                <p class="ir-v-total wk-mono ir-pol-total" data-heist-total aria-live="off">{{ __('landing.rob.total_fallback') }}</p>
                <p class="ir-v4-lede">{{ __('landing.rob.lede') }}</p>
                <ul class="ir-v4-moves ir-pol-moves" aria-label="{{ __('landing.rob.moves_label') }}">
                    @foreach (__('landing.rob.moves') as $key => $body)
                        <li><b>{{ __("wk::heist.moves.{$key}") }}</b><span>{{ $body }}</span></li>
                    @endforeach
                </ul>
                <p class="ir-v4-more">{{ __('landing.rob.more', ['guess' => __('wk::heist.moves.guess_code'), 'edit' => __('wk::heist.moves.edit_payload'), 'fee' => __('wk::heist.moves.fee_at_door')]) }}</p>
            </div>
            <div class="ir-pol-heist__art">
                <div class="ir-v4-shot ir-pol-framed">{!! $img('heist-board', __('landing.rob.alt')) !!}</div>
                <p class="ir-v4-result ir-pol-held"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ __('landing.rob.held') }}</span> {{ __('landing.rob.result') }}</p>
                <div class="ir-pol-judge">
                    <p class="ir-v4-micro">{{ __('landing.judges_line') }}</p>
                    <a class="ir-button ir-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
                </div>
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
