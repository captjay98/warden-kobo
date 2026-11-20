@extends('layouts.marketing')
@section('content')
    @php
        $p = [
            'farmer' => \App\Support\RoleLabel::inSentence('approver'),
            'mill' => \App\Support\RoleLabel::inSentence('seller'),
            'driver' => \App\Support\RoleLabel::inSentence('carrier'),
            'agent' => \App\Support\RoleLabel::inSentence('proposer'),
            'catalog' => config('inputrun.catalog_label'),
        ];
    @endphp

    {{-- 1. Hero: h1, one line, two buttons, a short chat and the exact-order approval card. --}}
    <section id="order" class="ir-o" aria-labelledby="order-title">
        <div class="wrap ir-m-wrap ir-o__grid">
            <div class="ir-o__head ir-m-enter">
                <h1 id="order-title">{{ __('landing.title') }}</h1>
                <p class="ir-m-lede">{{ __('landing.lede', $p) }}</p>
                <div class="ir-m-actions">
                    <a class="ir-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="ir-button ir-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
                </div>
                <p class="ir-muted">{{ __('landing.sandbox_line') }}</p>
            </div>

            <div class="ir-window ir-m-enter ir-m-enter--late" data-ui="window">
                <div class="ir-window__bar" aria-hidden="true">
                    <span class="ir-window__brand">
                        <span class="ir-window__dot"><x-wk::icon name="truck" /></span>
                        <span>{{ __('landing.window.title') }}</span>
                    </span>
                    <span class="ir-window__session wk-mono">{{ __('landing.window.session', $p) }}</span>
                </div>
                <figure class="ir-thread" aria-label="{{ __('landing.thread_label') }}">
                    <div class="ir-thread__chat">
                        <div class="ir-thread__msg-wrap">
                            <small class="ir-thread__sender">{{ \App\Support\RoleLabel::for('approver') }}</small>
                            <p class="ir-bubble ir-thread__me">{{ __('landing.chat.me') }}</p>
                        </div>
                        <div class="ir-agent">
                            <small class="ir-muted">{{ __('landing.chat.agent_label', $p) }}</small>
                            <p>{{ __('landing.chat.agent') }}</p>
                        </div>
                    </div>
                    @include('partials.approval-card', ['compact' => true])
                </figure>
            </div>
        </div>
    </section>

    {{-- 2. The problem: three short cards. --}}
    <section id="distance" class="ir-v-sec" aria-labelledby="problem-title">
        <div class="wrap ir-m-wrap">
            <h2 id="problem-title" class="ir-v-h2">{{ __('landing.problem.title') }}</h2>
            <ul class="ir-v-three">
                @foreach (__('landing.problem.items') as $item)
                    <li class="ir-v-card">
                        <h3>{{ $item['title'] }}</h3>
                        <p>{{ $item['body'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 3. How an order works: four steps, one visual (the two farm-gate codes). --}}
    <section id="flow" class="ir-v-sec ir-v-sec--tint" aria-labelledby="flow-title">
        <div class="wrap ir-m-wrap ir-v-how">
            <div>
                <h2 id="flow-title" class="ir-v-h2">{{ __('landing.flow.title') }}</h2>
                <ol class="ir-v-steps">
                    @foreach (__('landing.flow.steps') as $step)
                        <li class="ir-v-step">
                            <span class="ir-v-num" aria-hidden="true">{{ $loop->iteration }}</span>
                            <div>
                                <h3>{{ $step['title'] }}</h3>
                                <p>{{ strtr($step['body'], [':catalog' => $p['catalog'], ':mill' => $p['mill'], ':driver' => $p['driver']]) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="ir-gate-preview" data-ui="gate" aria-labelledby="gate-title">
                <p id="gate-title" class="ir-label">{{ __('landing.flow.gate_title') }}</p>
                <div class="ir-gate-preview__codes">
                    <div class="ir-gate-slip ir-gate-slip--ok">
                        <div class="ir-gate-slip__top">
                            <span class="ir-gate-slip__lbl"><x-wk::icon name="circle-check" />{{ __('landing.flow.release_label') }}</span>
                            <span class="ir-muted">{{ __('landing.flow.release_cond') }}</span>
                        </div>
                        <span class="ir-gate-slip__digits wk-mono">{{ __('landing.flow.release_digits') }}</span>
                    </div>
                    <div class="ir-gate-slip ir-gate-slip--no">
                        <div class="ir-gate-slip__top">
                            <span class="ir-gate-slip__lbl"><x-wk::icon name="shield-alert" />{{ __('landing.flow.reject_label') }}</span>
                            <span class="ir-muted">{{ __('landing.flow.reject_cond') }}</span>
                        </div>
                        <span class="ir-gate-slip__digits wk-mono">{{ __('landing.flow.reject_digits') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Try to rob it: the five attacks in short, an optional live total, and the sandbox button. --}}
    <section id="heist" class="ir-v-rob" aria-labelledby="heist-title">
        <div class="wrap ir-m-wrap ir-v-rob__in">
            <div class="ir-v-rob__copy">
                <h2 id="heist-title" class="ir-v-h2">{{ __('landing.rob.title') }}</h2>
                <p class="ir-v-intro">{{ __('landing.rob.lede') }}</p>
                <p class="ir-v-total wk-mono" data-heist-total aria-live="off">{{ __('landing.rob.total_fallback') }}</p>
                <a class="ir-button ir-button--secondary" data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a>
            </div>
            <ul class="ir-v-moves" data-ui="moves" aria-label="{{ __('landing.rob.moves_label') }}">
                @foreach (__('landing.rob.moves') as $move)
                    <li><span class="ir-v-num" aria-hidden="true">{{ $loop->iteration }}</span>{{ $move }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 5. Close: the honesty line, the MCP line once, Sign up and a link to the full details. --}}
    <section id="begin" class="ir-v-close" aria-labelledby="start-title">
        <div class="wrap ir-m-wrap ir-v-close__in">
            <div class="ir-v-close__copy">
                <h2 id="start-title" class="ir-v-h2">{{ __('landing.start.title') }}</h2>
                <p class="ir-v-honest">{{ __('landing.start.honesty', $p) }}</p>
                <p class="ir-rule__motto">{{ __('landing.rule.motto') }}</p>
            </div>
            <div class="ir-v-close__actions">
                <a class="ir-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                <p class="ir-m-quiet"><a href="{{ url('/about') }}">{{ __('landing.start.details') }}</a></p>
            </div>
        </div>
    </section>
@endsection
