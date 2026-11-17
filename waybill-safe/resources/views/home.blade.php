@extends('layouts.marketing')
@section('content')
    @php
        $p = [
            'buyer' => \App\Support\RoleLabel::inSentence('buyer'),
            'vendor' => \App\Support\RoleLabel::inSentence('seller'),
            'driver' => \App\Support\RoleLabel::inSentence('carrier'),
        ];
        $other = config('app.other_app_url', '#');
    @endphp

    {{-- Hero: one sentence, the three actions, and the real waybill ticket. --}}
    <section class="wb-m-hero" aria-labelledby="landing-title">
        <div class="wb-m-wrap wb-m-hero__in">
            <div class="wb-m-hero__copy wb-m-enter">
                <p class="wb-m-kicker">{{ __('landing.kicker') }}</p>
                <h1 id="landing-title">{{ __('landing.title') }}</h1>
                <p class="wb-m-lede">{{ __('landing.lede', $p) }}</p>
                <div class="wb-m-actions">
                    <a class="wb-button" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="wb-button wb-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                </div>
                <p class="wb-m-quiet"><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
                <p class="wb-muted">{{ __('landing.fee', $p) }}</p>
            </div>

            <div class="wb-m-hero__art wb-m-enter wb-m-enter--late" aria-hidden="true">
                <div class="wb-ticket wb-m-ticket">
                    <div class="wb-ticket__head"><span class="wb-ticket__title">{{ __('landing.ticket.head') }}</span><span class="wb-ticket__serial">No. WS-4821</span></div>
                    <div class="wb-ticket__body">
                        <span class="wb-stamp wb-stamp--ok wb-m-ticket__stamp">{{ __('landing.ticket.stamp') }}</span>
                        <p class="wb-m-mono-kicker">{{ __('landing.ticket.kicker') }}</p>
                        <div class="wb-m-route">
                            <div><b>Jibowu</b><small>{{ __('landing.ticket.from') }}</small></div>
                            <span class="wb-m-route__arrow"></span>
                            <div class="wb-m-route__to"><b>Kawo</b><small>{{ __('landing.ticket.to') }}</small></div>
                        </div>
                    </div>
                    <div class="wb-tear"></div>
                    <div class="wb-ticket__copy">
                        <div class="wb-m-stubside"><span>{{ __('landing.ticket.copy') }}</span><span>{{ __('landing.ticket.stub') }}</span></div>
                        <div class="wb-money"><span>{{ __('landing.ticket.item') }}</span><span class="wb-amount">₦150,000</span></div>
                        <div class="wb-money"><span>{{ __('landing.ticket.fee') }}</span><span class="wb-amount">₦5,000</span></div>
                        <div class="wb-money wb-money--total"><span>{{ __('landing.ticket.total') }}</span><span class="wb-amount">₦155,000</span></div>
                    </div>
                    <div class="wb-ticket__stub"><span>{{ __('landing.sandbox') }}</span><span>{{ __('landing.no_money') }}</span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- The two new things, first. --}}
    <section id="new" class="wb-m-section" aria-labelledby="new-title">
        <div class="wb-m-wrap">
            <h2 id="new-title" class="wb-m-h2">{{ __('landing.new.title') }}</h2>
            <div class="wb-m-two">
                <article class="wb-m-card">
                    <div class="wb-m-card__art" aria-hidden="true">
                        <span class="wb-stamp wb-stamp--ok wb-m-card__stamp">{{ __('landing.new.one_stamp') }}</span>
                        <p class="wb-m-prompt">{{ __('landing.new.one_prompt') }}</p>
                        <div class="wb-m-boxes"><span>4</span><span>8</span><span>1</span><span class="wb-m-boxes__cur"></span></div>
                        <div class="wb-m-keypad">
                            @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $k)<span>{{ $k }}</span>@endforeach
                        </div>
                    </div>
                    <h3>{{ __('landing.new.one_title') }}</h3>
                    <p>{{ __('landing.new.one_body', $p) }}</p>
                    <p class="wb-m-chiprow"><span class="wk-chip wk-chip--paid"><x-wk::icon name="circle-check" />{{ __('landing.new.one_note', $p) }}</span></p>
                </article>
                <article class="wb-m-card">
                    <div class="wb-m-card__art" aria-hidden="true">
                        <span class="wb-stamp wb-m-card__stamp">{{ __('landing.new.two_stamp') }}</span>
                        <div class="wb-m-route wb-m-route--back">
                            <div><b>Kawo</b><small>{{ __('landing.ticket.to') }}</small></div>
                            <span class="wb-m-route__arrow wb-m-route__arrow--back"></span>
                            <div class="wb-m-route__to"><b>Jibowu</b><small>{{ __('landing.ticket.from') }}</small></div>
                        </div>
                        <div class="wb-money"><span>{{ __('landing.new.two_refund', $p) }}</span><span class="wb-amount">₦145,000</span></div>
                        <div class="wb-money"><span>{{ __('landing.new.two_trip', $p) }}</span><span class="wb-amount">₦5,000</span></div>
                        <p class="wb-m-chiprow"><span class="wk-chip wk-chip--waiting"><x-wk::icon name="hourglass" />{{ __('landing.new.two_chip') }}</span></p>
                    </div>
                    <h3>{{ __('landing.new.two_title') }}</h3>
                    <p>{{ __('landing.new.two_body', $p) }}</p>
                </article>
            </div>
        </div>
    </section>

    {{-- How a deal works, in three steps. --}}
    <section id="how" class="wb-m-section wb-m-section--tint" aria-labelledby="how-title">
        <div class="wb-m-wrap">
            <h2 id="how-title" class="wb-m-h2">{{ __('landing.how') }}</h2>
            <ol class="wb-m-steps">
                <li class="wb-m-step">
                    <div class="wb-m-step__art" aria-hidden="true">
                        <p class="wb-link wk-mono">/d/…k3v9</p>
                        <p class="wb-m-fp wk-mono"><span>{{ __('landing.steps.1.fingerprint') }}</span> 3f9a 71c0 … 0b2e c21e</p>
                    </div>
                    <h3><span class="wb-m-num" aria-hidden="true">1</span>{{ __('landing.steps.1.title') }}</h3>
                    <p>{{ __('landing.steps.1.body', $p) }}</p>
                </li>
                <li class="wb-m-step">
                    <div class="wb-m-step__art" aria-hidden="true">
                        <div class="wb-money"><span>{{ __('landing.steps.2.held_line') }}</span><span class="wb-amount">₦155,000</span></div>
                        <div class="wb-money"><span>{{ __('landing.steps.2.vendor_line') }}</span><span class="wb-amount">₦0</span></div>
                        <div class="wb-money"><span>{{ __('landing.steps.2.driver_line') }}</span><span class="wb-amount">₦0</span></div>
                        <p class="wb-m-chiprow"><span class="wk-chip wk-chip--waiting"><x-wk::icon name="lock" />{{ __('landing.steps.2.held') }}</span></p>
                    </div>
                    <h3><span class="wb-m-num" aria-hidden="true">2</span>{{ __('landing.steps.2.title') }}</h3>
                    <p>{{ __('landing.steps.2.body', $p) }}</p>
                </li>
                <li class="wb-m-step">
                    <div class="wb-m-step__art" aria-hidden="true">
                        <div class="wb-m-slip wb-m-slip--release">
                            <span class="wb-stamp wb-stamp--ok wb-m-slip__stamp">{{ __('landing.steps.3.release_stamp') }}</span>
                            <p class="wb-m-slip__t">{{ __('landing.steps.3.release') }}</p>
                            <p class="wb-m-slip__when">{{ __('landing.steps.3.release_when') }}</p>
                            <p class="wb-m-slip__digits wk-mono">4 8 1 7</p>
                        </div>
                        <div class="wb-m-slip wb-m-slip--reject">
                            <span class="wb-stamp wb-m-slip__stamp">{{ __('landing.steps.3.reject_stamp') }}</span>
                            <p class="wb-m-slip__t">{{ __('landing.steps.3.reject') }}</p>
                            <p class="wb-m-slip__when">{{ __('landing.steps.3.reject_when') }}</p>
                            <p class="wb-m-slip__digits wk-mono">2 0 9 3</p>
                        </div>
                    </div>
                    <h3><span class="wb-m-num" aria-hidden="true">3</span>{{ __('landing.steps.3.title') }}</h3>
                    <p>{{ __('landing.steps.3.body', $p) }}</p>
                    <p class="wb-muted">{{ __('landing.steps.3.example') }}</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- Built on Warden + Kobo. --}}
    <section id="built" class="wb-m-built" aria-labelledby="built-title">
        <div class="wb-m-wrap wb-m-built__in">
            <div>
                <h2 id="built-title" class="wb-m-h2">{{ __('landing.built.title') }}</h2>
                <p>{{ __('landing.built.body') }}</p>
                <p>{{ __('landing.built.other') }}</p>
            </div>
            <a class="wb-m-built__link" href="{{ $other }}">{{ __('landing.built.link') }}<x-wk::icon name="arrow-right" /></a>
        </div>
    </section>
@endsection
