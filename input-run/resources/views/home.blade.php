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

    {{-- The order: the hero is the product. One sentence, the actions, then the whole conversation ending in the approval card. --}}
    <section id="order" class="ir-o" aria-labelledby="order-title">
        <div class="ir-m-wrap">
            <div class="ir-o__head ir-m-enter">
                <p class="ir-label">{{ __('landing.kicker') }}</p>
                <h1 id="order-title">{{ __('landing.title') }}</h1>
                <p class="ir-m-lede">{{ __('landing.lede', $p) }}</p>
                <div class="ir-m-actions">
                    <a class="ir-button" href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="ir-button ir-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                </div>
                <p class="ir-m-quiet"><a href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
                <p class="ir-muted">{{ __('landing.fact') }} <span class="ir-chip">{{ __('landing.sandbox') }}</span> {{ __('landing.no_money') }}</p>
            </div>

            <figure class="ir-thread ir-m-enter ir-m-enter--late" aria-label="{{ __('landing.thread_label') }}">
                <p class="ir-bubble ir-thread__me">{{ __('landing.chat.me') }}</p>
                <p class="ir-step"><x-wk::icon name="search" />{{ __('landing.chat.search', $p) }}</p>
                <div class="ir-agent">
                    <small class="ir-muted">{{ __('landing.chat.agent_label', $p) }}</small>
                    <p>{{ __('landing.chat.agent') }}</p>
                </div>

                <div class="ir-approve">
                    <div class="ir-approve__order">
                        <p class="ir-label">{{ __('landing.approve.heading', $p) }} <span class="wk-chip wk-chip--waiting"><x-wk::icon name="hourglass" />{{ __('landing.approve.draft_chip') }}</span></p>
                        <p class="ir-money"><span>{{ __('landing.approve.item') }}</span><span class="wk-mono">₦182,000</span></p>
                        <p class="ir-money"><span>{{ __('landing.approve.delivery') }}</span><span class="wk-mono">₦5,000</span></p>
                        <p class="ir-money ir-money--total"><span>{{ __('landing.approve.total') }}</span><span class="wk-mono">₦187,000</span></p>
                        <p class="ir-muted">{{ __('landing.approve.limit') }}</p>
                        <p class="ir-muted">{{ __('landing.approve.prices', $p) }}</p>
                    </div>
                    <div class="ir-approve__act">
                        <p class="ir-payee">{{ __('landing.approve.payee') }} · <b class="wk-mono">Sample Bank ••••4417</b></p>
                        <p class="ir-m-fp"><span>{{ __('landing.approve.fingerprint') }}</span> <span class="wk-mono">3f9a 71c0 … 0b2e c21e</span></p>
                        <p class="ir-approve__button">{{ __('landing.approve.button') }}</p>
                        <p class="ir-muted">{{ __('landing.approve.only', $p) }}</p>
                    </div>
                </div>
            </figure>
        </div>
    </section>

    {{-- The rule, said once, with the three ways it is enforced as plain text. --}}
    <section id="rule" class="ir-rule" aria-labelledby="rule-title">
        <div class="ir-m-wrap ir-rule__in">
            <div>
                <h2 id="rule-title" class="ir-rule__title">{{ __('landing.rule.title') }}</h2>
                <p class="ir-rule__body">{{ __('landing.rule.body', $p) }}</p>
                <p class="ir-rule__can">{{ __('landing.rule.can', $p) }}</p>
                <p class="ir-rule__motto">{{ __('landing.rule.motto') }}</p>
            </div>
            <div class="ir-rule__guards">
                <h3>{{ __('landing.rule.guards_title') }}</h3>
                <p class="ir-muted">{{ __('landing.rule.guards_lead') }}</p>
                <dl>
                    @foreach (__('landing.rule.guards') as $guard)
                        <dt>{{ $guard['title'] }}</dt>
                        <dd>{{ $guard['body'] }}</dd>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- The farm gate: count the bags, then give a code. --}}
    <section id="gate" class="ir-gate" aria-labelledby="gate-title">
        <div class="ir-m-wrap">
            <h2 id="gate-title" class="ir-gate__title">{{ __('landing.gate.title') }}</h2>
            <p class="ir-m-lede">{{ __('landing.gate.lede') }}</p>
            <ol class="ir-gate__seq">
                @foreach (__('landing.gate.steps') as $step)
                    <li><b>{{ $step['title'] }}</b><span>{{ $step['body'] }}</span></li>
                @endforeach
            </ol>
            <p class="ir-gate__codes"><span class="wk-chip wk-chip--release"><x-wk::icon name="check" />{{ __('landing.gate.release') }}</span> <span class="wk-chip wk-chip--reject"><x-wk::icon name="x" />{{ __('landing.gate.reject') }}</span></p>
            <p class="ir-muted ir-gate__outcome">{{ __('landing.gate.outcome', $p) }}</p>
        </div>
    </section>

    {{-- One unlinked line about the package. --}}
    <section id="package" class="ir-pkg" aria-labelledby="package-title">
        <div class="ir-m-wrap">
            <h2 id="package-title" class="ir-pkg__title">{{ __('landing.package.title') }}</h2>
            <p class="ir-muted">{{ __('landing.package.body') }}</p>
        </div>
    </section>
@endsection
