@extends('layouts.app')
@section('title', 'About this demo')
@section('content')
    <div class="wb-split">
        <div class="wb-split__main">
            <section class="wb-ticket" aria-labelledby="about-title">
                <div class="wb-ticket__head"><span class="wb-ticket__title">About</span></div>
                <div class="wb-ticket__body wb-prose">
                    <h1 id="about-title">About this demo</h1>
                    <p>This is a sandbox. No real money moves and nothing here is a bank or a deposit holder.</p>
                    <x-wk::honesty-notes>

                    </x-wk::honesty-notes>
                    <h2 id="return-fee">The return fee on a rejected parcel</h2>
                    @include('partials.return-fee-rule')
                </div>
            </section>
        </div>
        @guest
        <div class="wb-split__side">
            <section class="wb-card" aria-label="Try it">
                <h2>{{ __('landing.cta.title') }}</h2>
                <a class="wb-button" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                <a class="wb-button wb-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                <p class="wb-m-quiet"><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
            </section>
        </div>
        @endguest
    </div>
@endsection
