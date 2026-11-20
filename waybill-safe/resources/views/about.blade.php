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
        ];
    @endphp
    <div class="wb-split">
        <div class="wb-split__main">
            <section class="wb-ticket" aria-labelledby="about-title">
                <div class="wb-ticket__head"><span class="wb-ticket__title">About</span></div>
                <div class="wb-ticket__body wb-prose wb-about">
                    <h1 id="about-title">{{ __('about.title') }}</h1>
                    <p>{{ __('about.sandbox') }}</p>
                    <x-wk::honesty-notes>

                    </x-wk::honesty-notes>

                    <nav aria-label="{{ __('about.toc_label') }}">
                        <ul class="wb-about-toc">
                            @foreach (__('about.toc') as $id => $label)
                                <li><a href="#{{ $id }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </nav>

                    <h2 id="numbers">{{ __('about.numbers.title') }}</h2>
                    <p>{{ __('about.numbers.intro') }}</p>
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
                    <p>{{ strtr(__('about.numbers.pay_note'), $r) }} {{ strtr(__('about.numbers.rule'), $r) }}</p>
                    <p>{{ strtr(__('about.park_rule'), $r) }}</p>

                    <h2 id="people">{{ __('about.people.title') }}</h2>
                    <p>{{ __('about.people.intro') }}</p>
                    <div class="wb-about-tablewrap">
                        <table class="wb-about-table">
                            <caption class="sr-only">{{ __('about.people.title') }}</caption>
                            <thead><tr><th scope="col">{{ __('about.people.col_role') }}</th><th scope="col">{{ __('about.people.col_does') }}</th></tr></thead>
                            <tbody>
                                @foreach ([['seller', 'vendor'], ['buyer', 'buyer'], ['carrier', 'driver'], ['origin', 'park'], ['resolver', 'resolver']] as [$role, $key])
                                    <tr>
                                        <th scope="row">{{ RoleLabel::for($role) }}@if ($role === 'origin') / {{ RoleLabel::for('destination') }}@endif</th>
                                        <td>{{ strtr(__('about.people.'.$key.'.body'), $r) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h2 id="attacks">{{ __('about.attacks.title') }}</h2>
                    <p>{{ __('about.attacks.intro') }}</p>
                    <div class="wb-about-tablewrap">
                        <table class="wb-about-table">
                            <caption class="sr-only">{{ __('about.attacks.title') }}</caption>
                            <thead><tr><th scope="col">{{ __('about.attacks.attempt') }}</th><th scope="col">{{ __('about.attacks.result') }}</th></tr></thead>
                            <tbody>
                                @foreach (__('about.attacks.rows') as [$attempt, $result])
                                    <tr><th scope="row">{{ strtr($attempt, $r) }}</th><td>{{ strtr($result, $r) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <h2 id="limits">{{ __('about.limits.title') }}</h2>
                    <p>{{ __('about.limits.intro') }}</p>
                    <ul>
                        @foreach (__('about.limits.items') as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>

                    <h2 id="faq">{{ __('about.faq.title') }}</h2>
                    <div class="wb-about-faq">
                        @foreach (__('about.faq.items') as [$q, $a])
                            <details>
                                <summary>{{ strtr($q, $r) }}</summary>
                                <p>{{ strtr($a, $r) }}</p>
                            </details>
                        @endforeach
                    </div>

                    <h2 id="return-fee">{{ __('about.toc.return_fee') }}</h2>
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
