@extends('layouts.marketing')
@section('content')
    @php
        use App\Support\RoleLabel;
        $p = [
            'buyer' => RoleLabel::inSentence('buyer'),
            'vendor' => RoleLabel::inSentence('seller'),
            'driver' => RoleLabel::inSentence('carrier'),
            'origin' => RoleLabel::inSentence('origin'),
            'destination' => RoleLabel::inSentence('destination'),
        ];
    @endphp

    {{-- 1. Hero: h1, one line, two buttons, one phone showing the hold. --}}
    <section class="wb-m-hero" aria-labelledby="landing-title">
        <div class="wrap wb-m-wrap wb-m-hero__in">
            <div class="wb-m-hero__copy wb-m-enter">
                <h1 id="landing-title">{{ __('landing.title') }}</h1>
                <p class="wb-m-lede">{{ __('landing.lede', $p) }}</p>
                <div class="wb-m-actions">
                    <a class="wb-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="wb-button wb-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
                </div>
                <p class="wb-muted">{{ __('landing.sandbox_line') }}</p>
            </div>

            <div class="wb-m-hero__art wb-m-enter wb-m-enter--late" aria-hidden="true">
                <div class="wb-phone" data-ui="phone">
                    <div class="wb-phone__bar"><span>{{ __('landing.phone.buyer') }}</span><span class="wb-mono-s">WS-4821</span></div>
                    <div class="wb-phone__screen">
                        <div class="wb-ticket wb-m-ticket">
                            <div class="wb-ticket__head"><span class="wb-ticket__title">{{ __('landing.phone.head') }}</span><span class="wb-ticket__serial">No. WS-4821</span></div>
                            <div class="wb-ticket__body">
                                <span class="wb-stamp wb-stamp--ok wb-m-ticket__stamp">{{ __('landing.phone.stamp') }}</span>
                                <div class="wb-m-route">
                                    <div><b>Jibowu</b><small>{{ __('landing.phone.from') }}</small></div>
                                    <span class="wb-m-route__arrow"></span>
                                    <div class="wb-m-route__to"><b>Kawo</b><small>{{ __('landing.phone.to') }}</small></div>
                                </div>
                            </div>
                            <div class="wb-tear"></div>
                            <div class="wb-ticket__copy">
                                <div class="wb-money"><span>{{ __('landing.phone.item') }}</span><span class="wb-amount">₦150,000</span></div>
                                <div class="wb-money"><span>{{ __('landing.phone.fee') }}</span><span class="wb-amount">₦5,000</span></div>
                                <div class="wb-money wb-money--total"><span>{{ __('landing.phone.total') }}</span><span class="wb-amount">₦155,000</span></div>
                            </div>
                        </div>
                        <p class="wb-button wb-phone__button">{{ __('landing.phone.pay') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. The problem: three short cards. --}}
    <section id="problem" class="wb-m-section" aria-labelledby="problem-title">
        <div class="wrap wb-m-wrap">
            <h2 id="problem-title" class="wb-m-h2">{{ __('landing.problem.title') }}</h2>
            <ul class="wb-m-three">
                @foreach (__('landing.problem.cards') as $card)
                    <li class="wb-m-card">
                        <span class="wb-m-card__icon"><x-wk::icon :name="$card['icon']" /></span>
                        <h3>{{ $card['title'] }}</h3>
                        <p>{{ strtr($card['body'], [':buyer' => $p['buyer']]) }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 3. How it works: four steps, one visual (the release split). --}}
    <section id="how" class="wb-m-section wb-m-section--tint" aria-labelledby="how-title">
        <div class="wrap wb-m-wrap wb-m-how">
            <div>
                <h2 id="how-title" class="wb-m-h2">{{ __('landing.how.title') }}</h2>
                <ol class="wb-m-steps">
                    @foreach (__('landing.how.steps') as $step)
                        <li class="wb-m-step">
                            <span class="wb-m-num" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ strtr($step['body'], [':buyer' => $p['buyer'], ':vendor' => $p['vendor'], ':driver' => $p['driver'], ':origin' => $p['origin'], ':destination' => $p['destination']]) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="wb-ticket wb-m-split" data-ui="split" aria-labelledby="split-title">
                <div class="wb-ticket__head"><span id="split-title" class="wb-ticket__title">{{ __('landing.how.split_title') }}</span></div>
                <dl class="wb-ticket__body">
                    @foreach (__('landing.how.split_rows') as [$role, $verb, $amount])
                        <div class="wb-money"><dt>{{ $role === null ? $verb : RoleLabel::for($role).' '.$verb }}</dt><dd class="wb-amount">{{ $amount }}</dd></div>
                    @endforeach
                    <div class="wb-money wb-money--total"><dt>{{ __('landing.how.split_total') }}</dt><dd class="wb-amount">₦155,000</dd></div>
                </dl>
                <p class="wb-m-chiprow"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ __('landing.how.split_chip') }}</span></p>
            </div>
        </div>
    </section>

    {{-- 4. Try to rob it: the five attacks in short, an optional live total, and the sandbox button. --}}
    <section id="rob" class="wb-m-board" aria-labelledby="rob-title">
        <div class="wrap wb-m-wrap wb-m-rob">
            <div>
                <h2 id="rob-title" class="wb-m-h2">{{ __('landing.rob.title') }}</h2>
                <p class="wb-m-intro">{{ __('landing.rob.lede') }}</p>
                <p class="wb-m-total wk-mono" data-heist-total aria-live="off">{{ __('landing.rob.total_fallback') }}</p>
                <a class="wb-button wb-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
            </div>
            <ul class="wb-m-moves" data-ui="moves" aria-label="{{ __('landing.rob.moves_label') }}">
                @foreach (__('landing.rob.moves') as $move)
                    <li><span class="wb-m-num" aria-hidden="true">{{ $loop->iteration }}</span>{{ $move }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 5. Close: the honesty line, Sign up and a link to the full details. --}}
    <section id="start" class="wb-m-cta" aria-labelledby="cta-title">
        <div class="wrap wb-m-wrap wb-m-cta__in">
            <div>
                <h2 id="cta-title" class="wb-m-h2">{{ __('landing.close.title') }}</h2>
                <p class="wb-m-honest">{{ __('landing.close.honesty') }}</p>
            </div>
            <div class="wb-m-cta__actions">
                <a class="wb-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                <p class="wb-m-quiet"><a href="{{ url('/about') }}">{{ __('landing.close.details') }}</a></p>
            </div>
        </div>
    </section>
@endsection
