@extends('layouts.app')
@section('title', __('about.title'))
@section('content')
    @php
        use App\Support\RoleLabel;
        $r = [
            ':buyer' => RoleLabel::inSentence('buyer'),
            ':vendor' => RoleLabel::inSentence('seller'),
            ':driver' => RoleLabel::inSentence('carrier'),
            ':origin' => RoleLabel::inSentence('origin'),
            ':destination' => RoleLabel::inSentence('destination'),
            ':resolver' => RoleLabel::inSentence('resolver'),
            ':pickup' => \WardenKobo\Escrow\WindowWords::duration(\WardenKobo\Escrow\DealWindows::defaults()->hours('pickup')),
        ];
    @endphp
    <div class="wb-split">
        <div class="wb-split__main">
            <section class="wb-ticket" aria-labelledby="about-title">
                <div class="wb-ticket__head"><span class="wb-ticket__title">About</span></div>
                <div class="wb-ticket__body wb-prose wb-about">
                    <h1 id="about-title">{{ __('about.title') }}</h1>
                    <x-wk::honesty-notes>
                        <li>{{ __('about.sms') }}</li>
                        <li>{{ __('about.mcp') }}</li>
                    </x-wk::honesty-notes>

                    <h2>{{ __('about.people.title') }}</h2>
                    <p>{{ strtr(__('about.people.body'), $r) }}</p>
                    <h2>{{ __('about.ai.title') }}</h2>
                    <p>{{ __('about.ai.body') }}</p>
                    <h2>{{ __('about.ledger.title') }}</h2>
                    <p>{{ __('about.ledger.body') }}</p>

                    <h2 id="numbers">{{ __('about.numbers.title') }}</h2>
                    <div class="wb-about-split">
                        <div>
                            <h3>{{ strtr(__('about.numbers.release_title'), $r) }}</h3>
                            <dl>
                                @foreach (__('about.numbers.release_rows') as [$role, $verb, $amount])
                                    <div class="wb-money"><dt>{{ $role === null ? $verb : RoleLabel::for($role).' '.$verb }}</dt><dd class="wb-amount">{{ $amount }}</dd></div>
                                @endforeach
                                <div class="wb-money wb-money--total"><dt>{{ __('about.numbers.total') }}</dt><dd class="wb-amount">₦155,000</dd></div>
                            </dl>
                        </div>
                        <div>
                            <h3>{{ strtr(__('about.numbers.reject_title'), $r) }}</h3>
                            <dl>
                                @foreach (__('about.numbers.reject_rows') as [$role, $verb, $amount])
                                    <div class="wb-money"><dt>{{ $role === null ? $verb : RoleLabel::for($role).' '.$verb }}</dt><dd class="wb-amount">{{ $amount }}</dd></div>
                                @endforeach
                                <div class="wb-money wb-money--total"><dt>{{ __('about.numbers.total') }}</dt><dd class="wb-amount">₦155,000</dd></div>
                            </dl>
                        </div>
                    </div>
                    <p>{{ strtr(__('about.numbers.rule'), $r) }}</p>

                    <h2 id="faq">{{ __('about.faq.title') }}</h2>
                    <div class="wb-about-faq">
                        @foreach (__('about.faq.items') as [$q, $a])
                            <details>
                                <summary>{{ strtr($q, $r) }}</summary>
                                <p>{{ strtr($a, $r) }}</p>
                            </details>
                        @endforeach
                    </div>

                    <h2 id="return-fee">{{ __('about.return_fee') }}</h2>
                    @include('partials.return-fee-rule')
                </div>
            </section>
        </div>
        @guest
        <div class="wb-split__side">
            <section class="wb-card" aria-label="Try it">
                <h2>{{ __('landing.close.title') }}</h2>
                <a class="wb-button" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                <a class="wb-button wb-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <p class="wb-m-quiet"><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
            </section>
        </div>
        @endguest
    </div>
@endsection
