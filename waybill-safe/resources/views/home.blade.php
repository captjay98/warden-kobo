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
        // Real screenshots (sandbox data), webp in public/images/landing; the sizes are the files' own (MarketingLandingTest checks them).
        $size = [
            'hero-console' => [1600, 711], 'hero-buyer-pay' => [416, 900], 'how-split' => [872, 346],
            'product-pay' => [416, 900], 'product-hold' => [800, 305], 'product-codes' => [416, 900], 'product-keypad' => [416, 900],
            'product-split' => [416, 900], 'product-ledger' => [1118, 702], 'nigeria-pay' => [1280, 560], 'safety-inspector' => [1118, 504],
            'heist-board' => [1600, 843], 'judges-console' => [1600, 650],
        ];
        $img = fn (string $name, string $alt, bool $lazy = true): string => sprintf(
            '<img src="/images/landing/%s.webp" width="%d" height="%d" alt="%s"%s decoding="async">',
            $name, $size[$name][0], $size[$name][1], e($alt), $lazy ? ' loading="lazy"' : ' fetchpriority="high"',
        );
    @endphp

    {{-- 1. Hero: the owner's h1 and sub-line, two buttons, the micro-line; the real app; the four proof pairs docked at its foot. --}}
    <section id="top" class="wb-v3-hero" aria-labelledby="landing-title">
        <div class="wrap wb-m-wrap wb-v3-hero__in">
            <div class="wb-v3-hero__copy wb-m-enter">
                <h1 id="landing-title">{{ __('landing.hero.title') }}</h1>
                <p class="wb-v3-hero__sub">{{ __('landing.hero.sub', $p) }}</p>
                <div class="wb-m-actions">
                    <a class="wb-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="wb-button wb-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
                </div>
                <p class="wb-v3-micro">{{ __('landing.hero.micro') }}</p>
            </div>
            <div class="wb-v3-hero__art wb-m-enter wb-m-enter--late">
                <p class="wb-v3-tag">{{ __('landing.shot_label') }}</p>
                <div class="wb-v3-browser"><span class="wb-v3-browser__bar" aria-hidden="true"><i></i><i></i><i></i></span>{!! $img('hero-console', __('landing.hero.console_alt'), false) !!}</div>
                <div class="wb-v3-phone">{!! $img('hero-buyer-pay', __('landing.hero.phone_alt'), false) !!}</div>
            </div>
            <dl class="wb-v3-proof" aria-label="{{ __('landing.proof_label') }}">
                @foreach (__('landing.proof') as $i => $pair)
                    <div><dt>{{ __("landing.proof.{$i}.label", $p) }}</dt><dd>{{ $pair['value'] }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- 2. Three promises, one per party. --}}
    <section id="promises" class="wb-v3" aria-labelledby="promises-title">
        <div class="wrap wb-m-wrap">
            <h2 id="promises-title" class="wb-v3-h2">{{ __('landing.promises.title') }}</h2>
            <ul class="wb-v3-promises">
                @foreach (__('landing.promises.items') as $i => $item)
                    <li>
                        <span class="wb-v3-icon"><x-wk::icon :name="$item['icon']" /></span>
                        <span class="wb-v3-kicker">{{ RoleLabel::for($item['role']) }}</span>
                        <p>{{ __("landing.promises.items.{$i}.text", $p) }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 3. How a deal moves: four numbered steps, the release split, the reject outcome and the return-fee rule. --}}
    <section id="how" class="wb-v3 wb-v3--surface" aria-labelledby="how-title">
        <div class="wrap wb-m-wrap wb-v3-how">
            <div class="wb-v3-head">
                <h2 id="how-title" class="wb-v3-h2">{{ __('landing.how.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.how.lede') }}</p>
            </div>
            <ol class="wb-v3-steps">
                @foreach (__('landing.how.steps') as $i => $step)
                    <li class="wb-v3-step">
                        <span class="wb-v3-num" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ __("landing.how.steps.{$i}.body", $p) }}</p>
                    </li>
                @endforeach
            </ol>
            <div class="wb-v3-split">
                <h3>{{ __('landing.how.split_title') }}</h3>
                <div class="wb-v3-shot">{!! $img('how-split', __('landing.how.split_alt')) !!}</div>
                <p class="wb-v3-chiprow"><span class="wk-chip wk-chip--reject"><x-wk::icon name="x" />{{ __('landing.how.reject_chip') }}</span> {{ __('landing.how.reject', $p) }}</p>
                <p class="wb-m-quiet"><a href="{{ url('/about') }}#return-fee">{{ __('landing.how.rule_link') }}</a></p>
            </div>
        </div>
    </section>

    {{-- 4. Six parts of every deal, a real screenshot each; two screens, three cards a screen. --}}
    <section id="product" class="wb-v3 wb-v3--two" aria-labelledby="product-title">
        <div class="wrap wb-m-wrap">
            @foreach (array_chunk(__('landing.product.cards'), 3, true) as $half => $cards)
                <div class="wb-v3-screen">
                    @if ($half === 0)
                        <h2 id="product-title" class="wb-v3-h2">{{ __('landing.product.title') }}</h2>
                    @endif
                    <ul class="wb-v3-cards">
                        @foreach ($cards as $i => $card)
                            <li class="wb-v3-card{{ $card['phone'] ? ' wb-v3-card--phone' : '' }}">
                                <div class="wb-v3-card__media"><div class="{{ $card['phone'] ? 'wb-v3-phone' : 'wb-v3-browser' }}">@unless ($card['phone'])<span class="wb-v3-browser__bar" aria-hidden="true"><i></i><i></i><i></i></span>@endunless{!! $img($card['img'], $card['alt']) !!}</div></div>
                                <h3>{{ $card['title'] }}</h3>
                                <p>{{ __("landing.product.cards.{$i}.body", $p) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 5. The five people, labels from config/roles.php. --}}
    <section id="roles" class="wb-v3 wb-v3--surface" aria-labelledby="roles-title">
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

    {{-- 6. Local fit: five facts beside the pay screen at desktop. --}}
    <section id="nigeria" class="wb-v3" aria-labelledby="nigeria-title">
        <div class="wrap wb-m-wrap wb-v3-pair">
            <div class="wb-v3-head">
                <h2 id="nigeria-title" class="wb-v3-h2">{{ __('landing.nigeria.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.nigeria.lede', $p) }}</p>
            </div>
            <div class="wb-v3-rows">
                @foreach (__('landing.nigeria.rows') as $i => $row)
                    <div><h3>{{ $row['title'] }}</h3><p>{{ __("landing.nigeria.rows.{$i}.body", $p) }}</p></div>
                @endforeach
            </div>
            <div class="wb-v3-pair__art"><div class="wb-v3-browser"><span class="wb-v3-browser__bar" aria-hidden="true"><i></i><i></i><i></i></span>{!! $img('nigeria-pay', __('landing.nigeria.alt')) !!}</div></div>
        </div>
    </section>

    {{-- 7. Safety, two screens: the hard limits beside the inspector; Connect your own AI and the honesty block. --}}
    <section id="safety" class="wb-v3 wb-v3--two wb-v3--surface" aria-labelledby="safety-title">
        <div class="wrap wb-m-wrap">
            <div class="wb-v3-screen wb-v3-pair">
                <div class="wb-v3-head">
                    <h2 id="safety-title" class="wb-v3-h2">{{ __('landing.safety.title') }}</h2>
                    <p class="wb-v3-lede">{{ __('landing.safety.lede') }}</p>
                </div>
                <div class="wb-v3-rows wb-v3-rows--icons">
                    @foreach (__('landing.safety.rows') as $row)
                        <div><h3><span class="wb-v3-icon wb-v3-icon--sm"><x-wk::icon :name="$row['icon']" /></span>{{ $row['title'] }}</h3><p>{{ $row['body'] }}</p></div>
                    @endforeach
                </div>
                <div class="wb-v3-pair__art"><div class="wb-v3-shot wb-v3-shot--dark">{!! $img('safety-inspector', __('landing.safety.alt')) !!}</div></div>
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

    {{-- 8. The heist: the one dark band, the live counter and the Break It board. --}}
    <section id="rob" class="wb-v3 wb-v3--board" aria-labelledby="rob-title">
        <div class="wrap wb-m-wrap wb-v3-pair">
            <div class="wb-v3-head">
                <h2 id="rob-title" class="wb-v3-h2">{{ __('landing.heist.title') }}</h2>
                <p class="wb-v3-lede">{{ __('landing.heist.lede') }}</p>
            </div>
            <div class="wb-v3-heist">
                <p class="wb-v3-total wk-mono" data-heist-total aria-live="off">{{ __('landing.heist.total_fallback') }}</p>
                <ul class="wb-v3-moves" aria-label="{{ __('landing.heist.moves_label') }}">
                    @foreach (__('landing.heist.moves') as $move)
                        <li><b>{{ $move['name'] }}:</b> {{ $move['body'] }}</li>
                    @endforeach
                </ul>
                <p class="wb-v3-more">{{ __('landing.heist.more') }}</p>
                <p class="wb-v3-result"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ __('landing.heist.held') }}</span> {{ __('landing.heist.result') }}</p>
                <a class="wb-button wb-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
            </div>
            <div class="wb-v3-pair__art"><div class="wb-v3-shot">{!! $img('heist-board', __('landing.heist.alt')) !!}</div></div>
        </div>
    </section>

    {{-- 9. The judge sandbox, beside the console. --}}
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
