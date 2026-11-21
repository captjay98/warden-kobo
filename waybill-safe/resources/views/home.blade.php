@extends('layouts.marketing')
@section('content')
    @php
        use App\Support\RoleLabel;
        // Role words in the copy come from config/roles.php (lang/en/landing.php header note).
        $p = [
            'vendor' => RoleLabel::inSentence('seller'),
            'buyer' => RoleLabel::inSentence('buyer'),
            'driver' => RoleLabel::inSentence('carrier'),
            'origin' => RoleLabel::inSentence('origin'),
            'destination' => RoleLabel::inSentence('destination'),
            'resolver' => RoleLabel::inSentence('resolver'),
            'vendor_label' => RoleLabel::for('seller'),
            'driver_label' => RoleLabel::for('carrier'),
        ];
        // "Jibowu and Ojota in Lagos, Kawo in Kaduna, ...": where WaybillSafe works today, read from config/parks.php.
        $byCity = [];
        foreach (config('parks') as $park) {
            $byCity[$park['city']][] = $park['short'];
        }
        $places = array_map(fn (string $city, array $names): string => implode(' and ', $names).' in '.$city, array_keys($byCity), $byCity);
        $parks = count($places) > 1 ? implode(', ', array_slice($places, 0, -1)).' and '.end($places) : implode('', $places);
        // Real screenshots (sandbox data), webp in public/images/landing; the sizes are the files' own (MarketingLandingTest checks them).
        $size = [
            'hero-phone' => [416, 900],
            'product-pay' => [416, 900], 'product-hold' => [416, 900], 'product-dispatch' => [416, 900],
            'product-codes' => [416, 900], 'product-keypad' => [416, 900], 'product-split' => [416, 900],
            'nigeria-create' => [1600, 800], 'heist-board' => [1600, 843], 'judges-console' => [1600, 650],
        ];
        $img = fn (string $name, string $alt, bool $lazy = true): string => sprintf(
            '<img src="/images/landing/%s.webp" width="%d" height="%d" alt="%s"%s decoding="async">',
            $name, $size[$name][0], $size[$name][1], e($alt), $lazy ? ' loading="lazy"' : ' fetchpriority="high"',
        );
    @endphp

    {{-- 1. Hero: the owner's h1, the plain sub-line, two buttons, the micro-line; ONLY the buyer's phone (owner, v4 rule 4). --}}
    <section id="top" class="wb-v4-hero" aria-labelledby="landing-title">
        <div class="wrap wb-m-wrap wb-v4-hero__in">
            <div class="wb-v4-hero__copy wb-m-enter">
                <h1 id="landing-title">{{ __('landing.hero.title') }}</h1>
                <p class="wb-v4-hero__sub">{{ __('landing.hero.sub', $p) }}</p>
                <div class="wb-m-actions">
                    <a class="wb-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="wb-button wb-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
                </div>
                <p class="wb-v3-micro">{{ __('landing.hero.micro') }}</p>
            </div>
            <div class="wb-v4-hero__art wb-m-enter wb-m-enter--late">
                <p class="wb-v3-tag">{{ __('landing.shot_label') }}</p>
                <div class="wb-v3-phone">{!! $img('hero-phone', __('landing.hero.phone_alt'), false) !!}</div>
            </div>
        </div>
    </section>

    {{-- 2. Promises: the trip as a route, one stop per person, the benefit set large. --}}
    <section id="promises" class="wb-v3" aria-labelledby="promises-title">
        <div class="wrap wb-m-wrap">
            <h2 id="promises-title" class="wb-v3-h2">{{ __('landing.promises.title') }}</h2>
            <ol class="wb-v4-route" aria-label="{{ __('landing.promises.label') }}">
                @foreach (__('landing.promises.stops') as $i => $stop)
                    <li class="wb-v4-stop">
                        <span class="wb-v4-stop__pin" aria-hidden="true"><x-wk::icon :name="$stop['icon']" /></span>
                        <p class="wb-v3-kicker">{{ $stop['where'] }}</p>
                        <p class="wb-v4-stop__who">{{ RoleLabel::for($stop['role']) }}</p>
                        <h3>{{ $stop['title'] }}</h3>
                        <p>{{ __("landing.promises.stops.{$i}.body", $p) }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 3. How WaybillSafe works: four numbered steps for a real sale. --}}
    <section id="how" class="wb-v3 wb-v3--surface" aria-labelledby="how-title">
        <div class="wrap wb-m-wrap">
            <div class="wb-v3-head">
                <h2 id="how-title" class="wb-v3-h2">{{ __('landing.how.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.how.lede') }}</p>
            </div>
            <ol class="wb-v3-steps wb-v4-steps">
                @foreach (__('landing.how.steps') as $i => $step)
                    <li class="wb-v3-step">
                        <span class="wb-v3-num" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ __("landing.how.steps.{$i}.body", $p) }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 4. Where the money goes: the outcomes in general terms, beside the page's one worked example. --}}
    <section id="money" class="wb-v3" aria-labelledby="money-title">
        <div class="wrap wb-m-wrap wb-v3-pair">
            <div class="wb-v3-head">
                <h2 id="money-title" class="wb-v3-h2">{{ __('landing.money.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.money.lede', $p) }}</p>
            </div>
            <div class="wb-v3-rows wb-v3-rows--icons">
                @foreach (__('landing.money.outcomes') as $i => $row)
                    <div><h3><span class="wb-v3-icon wb-v3-icon--sm"><x-wk::icon :name="$row['icon']" /></span>{{ $row['title'] }}</h3><p>{{ __("landing.money.outcomes.{$i}.body", $p) }}</p></div>
                @endforeach
                <p class="wb-m-quiet"><a href="{{ url('/about') }}#return-fee">{{ __('landing.money.rule_link') }}</a></p>
            </div>
            <div class="wb-v3-pair__art">
                <div class="wb-v4-example" data-example>
                    <p class="wb-v4-example__label"><span class="wk-chip">{{ __('landing.money.example.label') }}</span></p>
                    <div class="wb-v4-example__group">
                        <h3>{{ __('landing.money.example.held_title') }}</h3>
                        <dl>
                            @foreach (__('landing.money.example.held') as $i => [$label, $amount])
                                <div><dt>{{ __("landing.money.example.held.{$i}.0", $p) }}</dt><dd class="wk-mono">{{ $amount }}</dd></div>
                            @endforeach
                            <div class="wb-v4-example__total"><dt>{{ __('landing.money.example.held_total.0', $p) }}</dt><dd class="wk-mono">{{ __('landing.money.example.held_total.1') }}</dd></div>
                        </dl>
                    </div>
                    <div class="wb-v4-example__split">
                        @foreach (['release', 'reject'] as $outcome)
                            <div class="wb-v4-example__group">
                                <h3><span class="wk-chip wk-chip--{{ $outcome === 'release' ? 'done' : 'reject' }}"><x-wk::icon :name="$outcome === 'release' ? 'circle-check' : 'x'" />{{ __("landing.money.example.{$outcome}_title") }}</span></h3>
                                <dl>
                                    @foreach (__("landing.money.example.{$outcome}") as $i => [$label, $amount])
                                        <div><dt>{{ __("landing.money.example.{$outcome}.{$i}.0", $p) }}</dt><dd class="wk-mono">{{ $amount }}</dd></div>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </div><!-- /example -->
            </div>
        </div>
    </section>

    {{-- 5. What it does: six real member screens, three a screen. --}}
    <section id="product" class="wb-v3 wb-v3--two wb-v3--surface" aria-labelledby="product-title">
        <div class="wrap wb-m-wrap">
            @foreach (array_chunk(__('landing.product.cards'), 3, true) as $half => $cards)
                <div class="wb-v3-screen">
                    @if ($half === 0)
                        <h2 id="product-title" class="wb-v3-h2">{{ __('landing.product.title') }}</h2>
                    @endif
                    <ul class="wb-v3-cards">
                        @foreach ($cards as $i => $card)
                            <li class="wb-v3-card wb-v3-card--phone">
                                <div class="wb-v3-card__media"><div class="wb-v3-phone">{!! $img($card['img'], $card['alt']) !!}</div></div>
                                <h3>{{ $card['title'] }}</h3>
                                <p>{{ __("landing.product.cards.{$i}.body", $p) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 6. The five people, labels from config/roles.php. --}}
    <section id="roles" class="wb-v3" aria-labelledby="roles-title">
        <div class="wrap wb-m-wrap">
            <div class="wb-v3-head">
                <h2 id="roles-title" class="wb-v3-h2">{{ __('landing.roles.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.roles.lede') }}</p>
            </div>
            <ul class="wb-v3-roles">
                @foreach (__('landing.roles.cards') as $card)
                    <li class="wb-v3-role">
                        <span class="wb-v3-icon"><x-wk::icon :name="$card['icon']" /></span>
                        <h3>{{ count($card['roles']) > 1 ? __('landing.roles.park_title') : RoleLabel::for($card['roles'][0]) }}</h3>
                        <p>{{ $card['body'] }}</p>
                    </li>
                @endforeach
            </ul>
            <p class="wb-v3-note"><x-wk::icon name="lock" />{{ __('landing.roles.payout') }}</p>
        </div>
    </section>

    {{-- 7. Local fit: five facts beside the vendor's New deal form at desktop. --}}
    <section id="nigeria" class="wb-v3 wb-v3--surface" aria-labelledby="nigeria-title">
        <div class="wrap wb-m-wrap wb-v3-pair">
            <div class="wb-v3-head">
                <h2 id="nigeria-title" class="wb-v3-h2">{{ __('landing.nigeria.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.nigeria.lede', $p) }}</p>
            </div>
            <div class="wb-v3-rows">
                @foreach (__('landing.nigeria.rows') as $i => $row)
                    <div><h3>{{ $row['title'] }}</h3><p>{{ __("landing.nigeria.rows.{$i}.body", $p + ['parks' => $parks]) }}</p></div>
                @endforeach
            </div>
            <div class="wb-v3-pair__art"><div class="wb-v3-browser"><span class="wb-v3-browser__bar" aria-hidden="true"><i></i><i></i><i></i></span>{!! $img('nigeria-create', __('landing.nigeria.alt')) !!}</div></div>
        </div>
    </section>

    {{-- 8. Safety, two screens: the checks beside a live checks card; Connect your own AI and the honesty block. --}}
    <section id="safety" class="wb-v3 wb-v3--two" aria-labelledby="safety-title">
        <div class="wrap wb-m-wrap">
            <div class="wb-v3-screen wb-v3-pair">
                <div class="wb-v3-head">
                    <h2 id="safety-title" class="wb-v3-h2">{{ __('landing.safety.title') }}</h2>
                    <p class="wb-v3-lede">{{ __('landing.safety.lede', $p) }}</p>
                </div>
                <div class="wb-v3-rows wb-v3-rows--icons">
                    @foreach (__('landing.safety.rows') as $i => $row)
                        <div><h3><span class="wb-v3-icon wb-v3-icon--sm"><x-wk::icon :name="$row['icon']" /></span>{{ $row['title'] }}</h3><p>{{ __("landing.safety.rows.{$i}.body", $p) }}</p></div>
                    @endforeach
                </div>
                <div class="wb-v3-pair__art">
                    <div class="wb-v4-checks">
                        <p class="wb-v3-kicker">{{ __('landing.safety.card_title') }}</p>
                        <ul>
                            @foreach (__('landing.safety.checks') as $check)
                                <li class="wb-v4-check"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ $check }}</span></li>
                            @endforeach
                        </ul>
                        <p class="wb-v4-checks__fail"><x-wk::icon name="shield-alert" />{{ __('landing.safety.card_fail') }}</p>
                    </div>
                </div>
            </div>
            <div class="wb-v3-screen wb-v3-limits">
                <div class="wb-v3-ai">
                    <p class="wb-v3-kicker">{{ __('landing.safety.ai_title') }}</p>
                    <h3 class="wb-v3-tagline">{{ __('landing.safety.ai_tagline') }}</h3>
                    <p>{{ __('landing.safety.ai_body') }}</p>
                </div>
                <div class="wb-v3-honesty">
                    <h3><x-wk::icon name="shield-alert" />{{ __('landing.safety.limits_title') }}</h3>
                    <ul>
                        @foreach (__('landing.safety.limits') as $i => $line)
                            <li>{{ __("landing.safety.limits.{$i}", $p) }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 9. The heist: the one dark band and the page's one dare, the live counter and the Break It board. --}}
    <section id="rob" class="wb-v3 wb-v3--board" aria-labelledby="rob-title">
        <div class="wrap wb-m-wrap wb-v3-pair">
            <div class="wb-v3-head">
                <h2 id="rob-title" class="wb-v3-h2">{{ __('landing.heist.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.heist.lede') }}</p>
            </div>
            <div class="wb-v3-heist">
                <p class="wb-v3-total wk-mono" data-heist-total aria-live="off">{{ __('landing.heist.total_fallback') }}</p>
                <ul class="wb-v3-moves" aria-label="{{ __('landing.heist.moves_label') }}">
                    @foreach (__('landing.heist.moves') as $key => $body)
                        <li><b>{{ __("wk::heist.moves.{$key}") }}:</b> {{ $body }}</li>
                    @endforeach
                </ul>
                <p class="wb-v3-more">{{ __('landing.heist.more', ['guess' => __('wk::heist.moves.guess_code'), 'edit' => __('wk::heist.moves.edit_payload'), 'fee' => __('wk::heist.moves.fee_at_door')]) }}</p>
                <p class="wb-v3-result"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ __('landing.heist.held') }}</span> {{ __('landing.heist.result') }}</p>
                <a class="wb-button wb-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
            </div>
            <div class="wb-v3-pair__art"><div class="wb-v3-shot">{!! $img('heist-board', __('landing.heist.alt')) !!}</div></div>
        </div>
    </section>

    {{-- 10. The judge sandbox, beside the console: the one place for judge words and the console screenshot. --}}
    <section id="judges" class="wb-v3" aria-labelledby="judges-title">
        <div class="wrap wb-m-wrap wb-v3-pair">
            <div class="wb-v3-head">
                <h2 id="judges-title" class="wb-v3-h2">{{ __('landing.judges_section.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.judges_section.lede') }}</p>
            </div>
            <div class="wb-v3-rows wb-v3-rows--icons">
                @foreach (__('landing.judges_section.rows') as $i => $row)
                    <div><h3><span class="wb-v3-icon wb-v3-icon--sm"><x-wk::icon :name="$row['icon']" /></span>{{ $row['title'] }}</h3><p>{{ __("landing.judges_section.rows.{$i}.body", $p) }}</p></div>
                @endforeach
                <p class="wb-v3-micro">{{ __('landing.judges_section.dollars') }}</p>
            </div>
            <div class="wb-v3-pair__art">
                <p class="wb-v3-tag">{{ __('landing.shot_label') }}</p>
                <div class="wb-v3-browser"><span class="wb-v3-browser__bar" aria-hidden="true"><i></i><i></i><i></i></span>{!! $img('judges-console', __('landing.judges_section.alt')) !!}</div>
            </div>
        </div>
    </section>
@endsection
