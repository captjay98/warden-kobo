@extends('layouts.app')
@section('content')
    <section class="wb-landing wb-stack" aria-labelledby="landing-title">
        <div class="wb-ticket">
            <div class="wb-ticket__head"><span class="wb-ticket__title">{{ __('landing.kicker') }}</span></div>
            <div class="wb-ticket__body wb-stack">
                <h1 id="landing-title">{{ __('landing.title') }}</h1>
                <p class="wb-muted">{{ __('landing.lede') }}</p>
            </div>
            <div class="wb-ticket__stub"><span>{{ __('landing.sandbox') }}</span><span>{{ __('landing.no_money') }}</span></div>
        </div>
        <h2>{{ __('landing.how') }}</h2>
        <ol class="wb-steps">
            @foreach (['step1', 'step2', 'step3'] as $step)
                <li>{{ __('landing.'.$step) }}</li>
            @endforeach
        </ol>
        <div class="wb-actions">
            <a class="wb-button" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
            <a class="wb-button wb-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
        </div>
        <p class="wb-muted wb-center"><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
    </section>
@endsection
