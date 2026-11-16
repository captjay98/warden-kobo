@extends('layouts.app')
@section('content')
    <section class="ir-landing ir-stack" aria-labelledby="landing-title">
        <div class="ir-card ir-stack">
            <p class="ir-label">{{ __('landing.kicker') }}</p>
            <h1 id="landing-title">{{ __('landing.title') }}</h1>
            <p class="ir-muted">{{ __('landing.lede', ['catalog' => config('inputrun.catalog_label')]) }}</p>
            <p class="ir-muted"><span class="ir-chip">{{ __('landing.sandbox') }}</span> {{ __('landing.no_money') }}</p>
        </div>
        <h2>{{ __('landing.how') }}</h2>
        <ol class="ir-steps">
            @foreach (['step1', 'step2', 'step3'] as $step)
                <li>{{ __('landing.'.$step) }}</li>
            @endforeach
        </ol>
        <div class="ir-actions">
            <a class="ir-button" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
            <a class="ir-button ir-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
        </div>
        <p class="ir-muted ir-center"><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
    </section>
@endsection
