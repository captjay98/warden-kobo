@extends('layouts.marketing')
@section('content')
    @php
        $p = [
            'farmer' => \App\Support\RoleLabel::inSentence('approver'),
            'mill' => \App\Support\RoleLabel::inSentence('seller'),
            'driver' => \App\Support\RoleLabel::inSentence('carrier'),
            'catalog' => config('inputrun.catalog_label'),
        ];
        $other = config('app.other_app_url', '#');
    @endphp

    {{-- Hero: one sentence, the three actions, and the agent chat. --}}
    <section class="ir-m-hero" aria-labelledby="landing-title">
        <div class="ir-m-wrap ir-m-hero__in">
            <div class="ir-m-hero__copy ir-m-enter">
                <p class="ir-label">{{ __('landing.kicker') }}</p>
                <h1 id="landing-title">{{ __('landing.title') }}</h1>
                <p class="ir-m-lede">{{ __('landing.lede', $p) }}</p>
                <div class="ir-m-actions">
                    <a class="ir-button" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="ir-button ir-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                </div>
                <p class="ir-m-quiet"><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
                <p class="ir-muted">{{ __('landing.fact') }} <span class="ir-chip">{{ __('landing.sandbox') }}</span> {{ __('landing.no_money') }}</p>
            </div>

            <div class="ir-m-hero__art ir-m-enter ir-m-enter--late" aria-hidden="true">
                <div class="ir-card ir-m-chat">
                    <p class="ir-bubble ir-m-bubble">{{ __('landing.chat.me') }}</p>
                    <p class="ir-step"><x-wk::icon name="search" />{{ __('landing.chat.search', $p) }}</p>
                    <div class="ir-agent">
                        <small class="ir-muted">{{ __('landing.chat.agent_label') }}</small>
                        <p>{{ __('landing.chat.agent') }}</p>
                    </div>
                    <p class="ir-m-draft"><span class="wk-chip wk-chip--waiting"><x-wk::icon name="hourglass" />{{ __('landing.chat.draft_chip') }}</span> <span class="wk-mono">{{ __('landing.chat.draft_line') }}</span></p>
                </div>
            </div>
        </div>
    </section>

    {{-- The two new things, first. --}}
    <section id="new" class="ir-m-section" aria-labelledby="new-title">
        <div class="ir-m-wrap">
            <h2 id="new-title" class="ir-m-h2">{{ __('landing.new.title') }}</h2>
            <div class="ir-m-two">
                <article class="ir-m-card">
                    <h3>{{ __('landing.new.one_title') }}</h3>
                    <p>{{ __('landing.new.one_body', $p) }}</p>
                    <div class="ir-m-art" aria-hidden="true">
                        <div class="ir-m-can-cannot">
                            <div>
                                <p class="ir-label">{{ __('landing.new.can_title') }}</p>
                                <ul class="ir-m-list">
                                    @foreach (__('landing.new.can') as $item)
                                        <li class="ir-m-can"><x-wk::icon name="check" />{{ strtr($item, [':catalog' => $p['catalog']]) }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <div>
                                <p class="ir-label">{{ __('landing.new.cannot_title') }}</p>
                                <ul class="ir-m-list">
                                    @foreach (__('landing.new.cannot') as $item)
                                        <li class="ir-m-cannot"><x-wk::icon name="x" />{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <div class="ir-m-compare">
                            <p><span class="ir-muted">{{ __('landing.new.one_approved') }}</span> <span class="wk-mono">3f9a 71c0 … 0b2e c21e</span></p>
                            <p><span class="ir-muted">{{ __('landing.new.one_now') }}</span> <span class="wk-mono">3f9a 71c0 … 0b2e c21e</span></p>
                            <p><span class="wk-chip wk-chip--paid"><x-wk::icon name="circle-check" />{{ __('landing.new.one_same') }}</span></p>
                            <p><span class="wk-chip wk-chip--blocked"><x-wk::icon name="shield-x" />{{ __('landing.new.one_diff') }}</span></p>
                        </div>
                    </div>
                </article>
                <article class="ir-m-card">
                    <h3>{{ __('landing.new.two_title') }}</h3>
                    <p>{{ __('landing.new.two_body') }}</p>
                    <ol class="ir-m-guards" aria-label="{{ __('landing.new.two_title') }}">
                        @foreach (__('landing.new.guards') as $guard)
                            <li>
                                <span class="ir-m-guards__icon" aria-hidden="true"><x-wk::icon name="shield-check" /></span>
                                <span><b>{{ $guard['title'] }}</b><br>{{ $guard['body'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                </article>
            </div>
        </div>
    </section>

    {{-- How an order works, in three steps. --}}
    <section id="how" class="ir-m-section ir-m-section--tint" aria-labelledby="how-title">
        <div class="ir-m-wrap">
            <h2 id="how-title" class="ir-m-h2">{{ __('landing.how') }}</h2>
            <ol class="ir-m-steps">
                <li class="ir-m-step">
                    <div class="ir-m-step__art" aria-hidden="true">
                        <p class="ir-bubble ir-m-bubble">{{ __('landing.chat.me') }}</p>
                        <p class="ir-step"><x-wk::icon name="search" />{{ __('landing.steps.1.search', $p) }} · {{ __('landing.steps.1.result') }}</p>
                        <p class="ir-m-draft"><span class="wk-chip wk-chip--waiting"><x-wk::icon name="hourglass" />{{ __('landing.chat.draft_chip') }}</span> <span class="wk-mono">{{ __('landing.steps.1.draft') }}</span></p>
                    </div>
                    <h3><span class="ir-m-num" aria-hidden="true">1</span>{{ __('landing.steps.1.title') }}</h3>
                    <p>{{ __('landing.steps.1.body', $p) }}</p>
                </li>
                <li class="ir-m-step">
                    <div class="ir-m-step__art ir-m-order" aria-hidden="true">
                        <p class="ir-money"><span>{{ __('landing.steps.2.item') }}</span><span class="wk-mono">₦182,000</span></p>
                        <p class="ir-money"><span>{{ __('landing.steps.2.delivery') }}</span><span class="wk-mono">₦5,000</span></p>
                        <p class="ir-money ir-money--total"><span>{{ __('landing.steps.2.total') }}</span><span class="wk-mono">₦187,000</span></p>
                        <div class="ir-meter"><span class="ir-m-meter"></span></div>
                        <p class="ir-muted">{{ __('landing.steps.2.limit') }}</p>
                        <p class="ir-payee">{{ __('landing.steps.2.payee') }} <b class="wk-mono">Sample Bank ••••4417</b></p>
                        <p class="ir-muted"><b class="wk-mono">₦177,000</b> {{ __('landing.steps.2.back') }}</p>
                        <p class="ir-m-fp"><span>{{ __('landing.steps.2.fingerprint') }}</span> <span class="wk-mono">3f9a 71c0 … 0b2e c21e</span></p>
                        <p class="ir-m-fakebtn">{{ __('landing.steps.2.button') }}</p>
                    </div>
                    <h3><span class="ir-m-num" aria-hidden="true">2</span>{{ __('landing.steps.2.title') }}</h3>
                    <p>{{ __('landing.steps.2.body', $p) }}</p>
                </li>
                <li class="ir-m-step">
                    <div class="ir-m-step__art ir-m-count" aria-hidden="true">
                        <p><b>{{ __('landing.steps.3.heading') }}</b></p>
                        <p class="ir-m-count__n"><span class="ir-m-count__btn">−</span><span class="wk-mono ir-m-count__num">10</span><span class="ir-m-count__btn">+</span></p>
                        <p class="ir-muted ir-center">{{ __('landing.steps.3.counted') }}</p>
                        <p class="ir-m-verdict"><x-wk::icon name="circle-check" />{{ __('landing.steps.3.verdict') }}</p>
                        <p class="ir-m-codes"><span class="wk-chip wk-chip--release"><x-wk::icon name="check" />{{ __('landing.steps.3.release') }}</span> <span class="wk-chip wk-chip--reject"><x-wk::icon name="x" />{{ __('landing.steps.3.reject') }}</span></p>
                    </div>
                    <h3><span class="ir-m-num" aria-hidden="true">3</span>{{ __('landing.steps.3.title') }}</h3>
                    <p>{{ __('landing.steps.3.body', $p) }}</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- Built on Warden + Kobo. --}}
    <section id="built" class="ir-m-built" aria-labelledby="built-title">
        <div class="ir-m-wrap ir-m-built__in">
            <div>
                <h2 id="built-title" class="ir-m-h2">{{ __('landing.built.title') }}</h2>
                <p>{{ __('landing.built.body') }}</p>
                <p>{{ __('landing.built.other') }}</p>
            </div>
            <a class="ir-button ir-m-built__link" href="{{ $other }}">{{ __('landing.built.link') }}<x-wk::icon name="arrow-right" /></a>
        </div>
    </section>
@endsection
