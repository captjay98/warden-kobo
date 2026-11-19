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
            'resolver' => RoleLabel::inSentence('resolver'),
        ];
        $r = array_combine(array_map(fn (string $k): string => ':'.$k, array_keys($p)), $p);
    @endphp

    {{-- 1. Hero: asymmetric dispatch copy + overlapping buyer waybill phone and driver keypad side by side. --}}
    <section class="wb-m-hero" aria-labelledby="landing-title">
        <div class="wb-m-wrap wb-m-hero__in">
            <div class="wb-m-hero__copy wb-m-enter">
                <div class="wb-m-hero__meta">
                    <span class="wb-m-serial">{{ __('landing.serials.hero') }}</span>
                    <span class="wb-m-kicker">{{ __('landing.kicker') }}</span>
                </div>
                <h1 id="landing-title">{{ __('landing.title') }}</h1>
                <p class="wb-m-lede">{{ __('landing.lede', $p) }}</p>
                <div class="wb-m-actions">
                    <a class="wb-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="wb-button wb-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                </div>
                <div class="wb-m-hero__foot">
                    <p class="wb-m-quiet"><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
                    <p class="wb-muted">{{ __('landing.fee', $p) }}</p>
                </div>
            </div>

            <div class="wb-m-hero__art wb-m-enter wb-m-enter--late" aria-hidden="true">
                <div class="wb-phone wb-phone--buyer">
                    <div class="wb-phone__bar"><span>{{ __('landing.phone.buyer') }}</span><span class="wb-mono-s">WS-4821</span></div>
                    <div class="wb-phone__screen">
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
                            <div class="wb-tear">
                                <svg class="wb-tear__scissors" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.12 15.88"/><path d="M14.47 14.48 20 20"/><path d="M8.12 8.12 12 12"/></svg>
                            </div>
                            <div class="wb-ticket__copy">
                                <div class="wb-m-stubside"><span>{{ __('landing.ticket.copy') }}</span><span>{{ __('landing.ticket.stub') }}</span></div>
                                <div class="wb-money"><span>{{ __('landing.ticket.item') }}</span><span class="wb-amount">₦150,000</span></div>
                                <div class="wb-money"><span>{{ __('landing.ticket.fee') }}</span><span class="wb-amount">₦5,000</span></div>
                                <div class="wb-money wb-money--total"><span>{{ __('landing.ticket.total') }}</span><span class="wb-amount">₦155,000</span></div>
                            </div>
                            <div class="wb-ticket__stub"><span>{{ __('landing.sandbox') }}</span><span>{{ __('landing.no_money') }}</span></div>
                        </div>
                        <p class="wb-m-fp wk-mono"><span>{{ __('landing.phone.fingerprint') }}</span> 3f9a 71c0 … 0b2e c21e</p>
                        <p class="wb-button wb-phone__button">{{ __('landing.phone.pay') }}</p>
                    </div>
                </div>
                <div class="wb-phone wb-phone--driver">
                    <div class="wb-phone__bar"><span>{{ __('landing.phone.driver') }}</span><span class="wb-mono-s">D3</span></div>
                    <div class="wb-phone__screen">
                        <p class="wb-m-prompt">{{ __('landing.phone.paid_either') }}</p>
                        <p class="wb-mono-s">{{ __('landing.phone.enter') }}</p>
                        <div class="wb-m-boxes"><span>4</span><span>8</span><span>1</span><span class="wb-m-boxes__cur"></span></div>
                        <div class="wb-m-keypad">
                            @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $k)<span>{{ $k }}</span>@endforeach
                        </div>
                        <p class="wb-m-chiprow"><span class="wk-chip wk-chip--paid"><x-wk::icon name="circle-check" />₦5,000</span></p>
                    </div>
                </div>
            </div>
        <ul class="wb-m-why" aria-label="{{ __('landing.proof_label') }}">
            @foreach (__('landing.proof') as $fact)
                <li>
                    <span class="wb-m-why__icon"><x-wk::icon :name="$fact['icon']" /></span>
                    <div><h2>{{ $fact['title'] }}</h2><p>{{ strtr($fact['body'], $r) }}</p></div>
                </li>
            @endforeach
        </ul>
        </div>
    </section>

    {{-- 3. Lead idea: the motor park is part of the deal. --}}
    <section id="rule" class="wb-m-board" aria-labelledby="rule-title">
        <div class="wb-m-wrap">
            <div class="wb-m-sechead wb-m-sechead--board">
                <div class="wb-m-sechead__top">
                    <span class="wb-m-serial">{{ __('landing.serials.rule') }}</span>
                    <span class="wb-m-sechead__rule" aria-hidden="true"></span>
                    <span class="wb-m-mono-kicker">{{ __('landing.rule.kicker') }}</span>
                </div>
                <h2 id="rule-title" class="wb-m-h2">{{ __('landing.rule.title') }}</h2>
                <p class="wb-m-intro">{{ __('landing.rule.intro') }}</p>
            </div>
            <div class="wb-m-two">
                <article class="wb-m-card wb-m-card--light">
                    <div class="wb-m-card__art" aria-hidden="true">
                        <span class="wb-stamp wb-stamp--ok wb-m-card__stamp">{{ __('landing.rule.one_stamp') }}</span>
                        <p class="wb-m-prompt">{{ __('landing.rule.one_prompt') }}</p>
                        <div class="wb-m-boxes"><span>4</span><span>8</span><span>1</span><span class="wb-m-boxes__cur"></span></div>
                        <div class="wb-m-keypad">
                            @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $k)<span>{{ $k }}</span>@endforeach
                        </div>
                    </div>
                    <h3>{{ __('landing.rule.one_title') }}</h3>
                    <p>{{ __('landing.rule.one_body', $p) }}</p>
                    <p class="wb-m-chiprow"><span class="wk-chip wk-chip--paid"><x-wk::icon name="circle-check" />{{ __('landing.rule.one_note', $p) }}</span></p>
                    <p class="wb-muted">{{ __('landing.rule.lock') }}</p>
                </article>
                <article class="wb-m-card wb-m-card--light">
                    <div class="wb-m-card__art" aria-hidden="true">
                        <span class="wb-stamp wb-m-card__stamp">{{ __('landing.rule.two_stamp') }}</span>
                        <div class="wb-m-route wb-m-route--back">
                            <div><b>Kawo</b><small>{{ __('landing.ticket.to') }}</small></div>
                            <span class="wb-m-route__arrow wb-m-route__arrow--back"></span>
                            <div class="wb-m-route__to"><b>Jibowu</b><small>{{ __('landing.ticket.from') }}</small></div>
                        </div>
                        <div class="wb-money"><span>{{ __('landing.rule.two_refund', $p) }}</span><span class="wb-amount">₦145,000</span></div>
                        <div class="wb-money"><span>{{ __('landing.rule.two_trip', $p) }}</span><span class="wb-amount">₦5,000</span></div>
                        <p class="wb-m-chiprow"><span class="wk-chip wk-chip--waiting"><x-wk::icon name="hourglass" />{{ __('landing.rule.two_chip') }}</span></p>
                    </div>
                    <h3>{{ __('landing.rule.two_title') }}</h3>
                    <p>{{ __('landing.rule.two_body', $p) }}</p>
                </article>
            </div>
        </div>
    </section>

    {{-- 4. How a deal works: 4-step perforated waybill sequence. --}}
    <section id="how" class="wb-m-section wb-m-section--tint" aria-labelledby="how-title">
        <div class="wb-m-wrap">
            <div class="wb-m-sechead">
                <div class="wb-m-sechead__top">
                    <span class="wb-m-serial">{{ __('landing.serials.how') }}</span>
                    <span class="wb-m-sechead__rule" aria-hidden="true"></span>
                    <span class="wb-m-mono-kicker">{{ __('landing.nav_how') }}</span>
                </div>
                <h2 id="how-title" class="wb-m-h2">{{ __('landing.how') }}</h2>
                <p class="wb-m-intro">{{ __('landing.how_intro') }}</p>
            </div>
            <ol class="wb-m-steps wb-m-steps--four">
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
                        <div class="wb-money"><span>{{ __('landing.steps.2.vendor_line', $p) }}</span><span class="wb-amount">₦0</span></div>
                        <div class="wb-money"><span>{{ __('landing.steps.2.driver_line', $p) }}</span><span class="wb-amount">₦0</span></div>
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
                <li class="wb-m-step">
                    <div class="wb-m-step__art" aria-hidden="true">
                        <div class="wb-money"><span>{{ RoleLabel::for('seller') }}</span><span class="wb-amount">₦147,750</span></div>
                        <div class="wb-money"><span>{{ RoleLabel::for('carrier') }}</span><span class="wb-amount">₦5,000</span></div>
                        <div class="wb-money"><span>{{ __('landing.steps.4.fee') }}</span><span class="wb-amount">₦2,250</span></div>
                        <p class="wb-m-chiprow"><span class="wk-chip wk-chip--done"><x-wk::icon name="circle-check" />{{ __('landing.steps.4.chip') }}</span></p>
                    </div>
                    <h3><span class="wb-m-num" aria-hidden="true">4</span>{{ __('landing.steps.4.title') }}</h3>
                    <p>{{ __('landing.steps.4.body', $p) }}</p>
                </li>
            </ol>
        </div>
    </section>

    {{-- 5. The problem: three questions buyers ask, each paired with its dispatch rule ticket. --}}
    <section id="problem" class="wb-m-section" aria-labelledby="problem-title">
        <div class="wb-m-wrap">
            <div class="wb-m-sechead">
                <div class="wb-m-sechead__top">
                    <span class="wb-m-serial">{{ __('landing.serials.problem') }}</span>
                    <span class="wb-m-sechead__rule" aria-hidden="true"></span>
                    <span class="wb-m-mono-kicker">{{ __('landing.problem.kicker') }}</span>
                </div>
                <h2 id="problem-title" class="wb-m-h2">{{ __('landing.problem.title') }}</h2>
                <p class="wb-m-intro">{{ __('landing.problem.intro', $p) }}</p>
            </div>
            <ul class="wb-m-three">
                @foreach (__('landing.problem.q') as $q)
                    <li class="wb-m-card wb-m-problem-card">
                        <div class="wb-m-problem-card__head" aria-hidden="true">
                            <span class="wb-m-problem-card__tag wk-mono">{{ $q['tag'] }}</span>
                            <span class="wb-m-problem-card__metric wk-mono">{{ $q['metric'] }}</span>
                        </div>
                        <div class="wb-m-problem-card__body">
                            <h3 class="wb-m-q">{{ $q['title'] }}</h3>
                            <p>{{ strtr($q['body'], $r) }}</p>
                        </div>
                        <p class="wb-m-problem-card__foot wk-mono">{{ $q['stamp'] }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 6. Who sees what: the five real role screens, drawn small. --}}
    <section id="roles" class="wb-m-section wb-m-section--tint" aria-labelledby="roles-title">
        <div class="wb-m-wrap">
            <div class="wb-m-sechead">
                <div class="wb-m-sechead__top">
                    <span class="wb-m-serial">{{ __('landing.serials.roles') }}</span>
                    <span class="wb-m-sechead__rule" aria-hidden="true"></span>
                    <span class="wb-m-mono-kicker">{{ __('landing.roles.kicker') }}</span>
                </div>
                <h2 id="roles-title" class="wb-m-h2">{{ __('landing.roles.title') }}</h2>
                <p class="wb-m-intro">{{ __('landing.roles.intro') }}</p>
            </div>
            <ul class="wb-m-roles">
                <li class="wb-m-role">
                    <div class="wb-m-mini" aria-hidden="true">
                        <p class="wb-m-mini__bar">{{ __('landing.roles.vendor.screen') }}</p>
                        <p class="wb-m-mini__field"><span>{{ __('landing.roles.vendor.field_item') }}</span></p>
                        <p class="wb-m-mini__field wk-mono"><span>{{ __('landing.roles.vendor.field_price') }}</span> 150,000</p>
                        <div class="wb-money wb-money--total"><span>{{ __('landing.roles.vendor.you_get') }}</span><span class="wb-amount">₦147,750</span></div>
                        <p class="wb-button wb-phone__button">{{ __('landing.roles.vendor.button') }}</p>
                    </div>
                    <h3>{{ RoleLabel::for('seller') }}</h3>
                    <p>{{ __('landing.roles.vendor.body', $p) }}</p>
                </li>
                <li class="wb-m-role">
                    <div class="wb-m-mini" aria-hidden="true">
                        <p class="wb-m-mini__bar">{{ __('landing.roles.buyer.screen') }}</p>
                        <p class="wb-ticket__route">JIBOWU → KAWO</p>
                        <div class="wb-money wb-money--total"><span>{{ __('landing.roles.buyer.you_pay') }}</span><span class="wb-amount">₦155,000</span></div>
                        <p class="wb-button wb-phone__button">{{ __('landing.roles.buyer.button') }}</p>
                    </div>
                    <h3>{{ RoleLabel::for('buyer') }}</h3>
                    <p>{{ __('landing.roles.buyer.body', $p) }}</p>
                </li>
                <li class="wb-m-role">
                    <div class="wb-m-mini" aria-hidden="true">
                        <p class="wb-m-mini__bar">{{ __('landing.roles.driver.screen') }}</p>
                        <div class="wb-money"><span>{{ __('landing.roles.driver.fee') }}</span><span class="wb-amount">₦5,000</span></div>
                        <p class="wb-m-mini__field"><span>{{ __('landing.roles.driver.label') }}</span></p>
                        <div class="wb-m-boxes"><span>4</span><span>8</span><span class="wb-m-boxes__cur"></span><span></span></div>
                        <p class="wb-muted">{{ __('landing.roles.driver.note') }}</p>
                    </div>
                    <h3>{{ RoleLabel::for('carrier') }}</h3>
                    <p>{{ __('landing.roles.driver.body', $p) }}</p>
                </li>
                <li class="wb-m-role">
                    <div class="wb-m-mini" aria-hidden="true">
                        <p class="wb-m-mini__bar">{{ __('landing.roles.park.screen') }}</p>
                        <p class="wb-m-chiprow"><span class="wk-chip wk-chip--waiting"><x-wk::icon name="hourglass" />{{ __('landing.rule.two_chip') }}</span></p>
                        <p class="wb-button wb-phone__button">{{ __('landing.roles.park.button') }}</p>
                    </div>
                    <h3>{{ RoleLabel::for('origin') }}<span class="wb-m-role__and"> / </span>{{ RoleLabel::for('destination') }}</h3>
                    <p>{{ __('landing.roles.park.body', $p) }}</p>
                </li>
                <li class="wb-m-role">
                    <div class="wb-m-mini" aria-hidden="true">
                        <p class="wb-m-mini__bar">{{ __('landing.roles.resolver.screen') }}</p>
                        <p class="wb-amount">{{ __('landing.roles.resolver.held') }}</p>
                        <p class="wb-difference wk-mono">{{ __('landing.roles.resolver.left') }}</p>
                        <p class="wb-button wb-phone__button">{{ __('landing.roles.resolver.button') }}</p>
                    </div>
                    <h3>{{ RoleLabel::for('resolver') }}</h3>
                    <p>{{ __('landing.roles.resolver.body', $p) }}</p>
                </li>
            </ul>
        </div>
    </section>

    {{-- 7. Fees and money: tear-off waybill ticket + release and reject payout slips. --}}
    <section id="fees" class="wb-m-section" aria-labelledby="fees-title">
        <div class="wb-m-wrap">
            <div class="wb-m-sechead">
                <div class="wb-m-sechead__top">
                    <span class="wb-m-serial">{{ __('landing.serials.fees') }}</span>
                    <span class="wb-m-sechead__rule" aria-hidden="true"></span>
                    <span class="wb-m-mono-kicker">{{ __('landing.fees.kicker') }}</span>
                </div>
                <h2 id="fees-title" class="wb-m-h2">{{ __('landing.fees.title') }}</h2>
                <p class="wb-m-intro">{{ __('landing.fees.intro') }}</p>
            </div>
            <div class="wb-m-fees">
                <div class="wb-ticket wb-m-feecard">
                    <div class="wb-ticket__head"><span class="wb-ticket__title">{{ __('landing.fees.pay', $p) }}</span><span class="wb-ticket__serial">{{ __('landing.ticket.stub') }}</span></div>
                    <div class="wb-ticket__body">
                        <p class="wb-m-big wk-mono">{{ __('landing.fees.pay_value') }}</p>
                        <p>{{ __('landing.fees.pay_note') }}</p>
                        <div class="wb-m-bar-split" role="img" aria-label="{{ __('landing.fees.release_title', $p) }}: ₦147,750, ₦5,000, ₦2,250">
                            <span style="--w: 95.32%"></span><span style="--w: 3.23%"></span><span style="--w: 1.45%"></span>
                        </div>
                    </div>
                    <div class="wb-tear"></div>
                    <div class="wb-ticket__copy">
                        <p class="wb-m-feecard__rule">{{ __('landing.fees.rule', $p) }}</p>
                    </div>
                </div>
                <div class="wb-m-feecard wb-m-feecard--plain wb-m-feecard--release">
                    <h3>{{ __('landing.fees.release_title', $p) }}</h3>
                    <dl class="wb-m-dl">
                        @foreach (__('landing.fees.release_rows') as [$role, $verb, $amount])
                            <div class="wb-money"><dt>{{ $role === null ? $verb : RoleLabel::for($role).' '.$verb }}</dt><dd class="wb-amount">{{ $amount }}</dd></div>
                        @endforeach
                        <div class="wb-money wb-money--total"><dt>{{ __('landing.fees.total') }}</dt><dd class="wb-amount">₦155,000</dd></div>
                    </dl>
                </div>
                <div class="wb-m-feecard wb-m-feecard--plain wb-m-feecard--reject">
                    <h3>{{ __('landing.fees.reject_title', $p) }}</h3>
                    <dl class="wb-m-dl">
                        @foreach (__('landing.fees.reject_rows') as [$role, $verb, $amount])
                            <div class="wb-money"><dt>{{ $role === null ? $verb : RoleLabel::for($role).' '.$verb }}</dt><dd class="wb-amount">{{ $amount }}</dd></div>
                        @endforeach
                        <div class="wb-money wb-money--total"><dt>{{ __('landing.fees.total') }}</dt><dd class="wb-amount">₦155,000</dd></div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    {{-- 8. What can go wrong: asymmetric 1/3 + 2/3 incident dispatch log. --}}
    <section id="risks" class="wb-m-section wb-m-section--tint" aria-labelledby="risks-title">
        <div class="wb-m-wrap wb-m-risks">
            <div class="wb-m-risks__lead">
                <div class="wb-m-sechead">
                    <div class="wb-m-sechead__top">
                        <span class="wb-m-serial">{{ __('landing.serials.risks') }}</span>
                        <span class="wb-m-mono-kicker">{{ __('landing.risks.kicker') }}</span>
                    </div>
                    <h2 id="risks-title" class="wb-m-h2">{{ __('landing.risks.title') }}</h2>
                    <p class="wb-m-intro">{{ __('landing.risks.intro') }}</p>
                </div>
                <div class="wb-m-risks__badge">
                    <span class="wb-m-mono-kicker">{{ __('landing.risks.summary_label') }}</span>
                    <strong class="wk-mono">{{ __('landing.risks.summary_value') }}</strong>
                </div>
            </div>
            <div class="wb-m-tablewrap">
                <table class="wb-m-table">
                    <caption class="sr-only">{{ __('landing.risks.title') }}</caption>
                    <thead><tr><th scope="col">{{ __('landing.risks.attempt') }}</th><th scope="col">{{ __('landing.risks.result') }}</th></tr></thead>
                    <tbody>
                        @foreach (__('landing.risks.rows') as [$attempt, $result])
                            <tr><th scope="row">{{ strtr($attempt, $r) }}</th><td>{{ strtr($result, $r) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- 9. Honesty and safety: near-black dispatch board. --}}
    <section id="honesty" class="wb-m-board" aria-labelledby="honesty-title">
        <div class="wb-m-wrap wb-m-honesty">
            <div>
                <div class="wb-m-sechead wb-m-sechead--board">
                    <div class="wb-m-sechead__top">
                        <span class="wb-m-serial">{{ __('landing.serials.honesty') }}</span>
                        <span class="wb-m-mono-kicker">{{ __('landing.honesty.kicker') }}</span>
                    </div>
                    <h2 id="honesty-title" class="wb-m-h2">{{ __('landing.honesty.title') }}</h2>
                    <p class="wb-m-intro">{{ __('landing.honesty.intro') }}</p>
                </div>
                <p><a class="wb-m-board__link" href="{{ url('/about') }}">{{ __('landing.honesty.about') }}</a></p>
            </div>
            <ul class="wb-m-checks">
                @foreach (__('landing.honesty.items') as $item)
                    <li><x-wk::icon name="shield-alert" /><span>{{ $item }}</span></li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- 10. FAQ: 1/3 sticky heading + 2/3 accordion. --}}
    <section id="faq" class="wb-m-section" aria-labelledby="faq-title">
        <div class="wb-m-wrap wb-m-faq">
            <div class="wb-m-sechead wb-m-faq__lead">
                <div class="wb-m-sechead__top">
                    <span class="wb-m-serial">{{ __('landing.serials.faq') }}</span>
                    <span class="wb-m-mono-kicker">{{ __('landing.faq.kicker') }}</span>
                </div>
                <h2 id="faq-title" class="wb-m-h2">{{ __('landing.faq.title') }}</h2>
            </div>
            <div class="wb-m-faq__list">
                @foreach (__('landing.faq.items') as [$q, $a])
                    <details class="wb-m-q-item">
                        <summary>{{ strtr($q, $r) }}</summary>
                        <p>{{ strtr($a, $r) }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 11. Closing call to action: full-bleed chrome yellow dispatch stamp band. --}}
    <section id="start" class="wb-m-cta" aria-labelledby="cta-title">
        <div class="wb-m-wrap wb-m-cta__in">
            <div>
                <span class="wb-m-serial wb-m-serial--ink">{{ __('landing.serials.cta') }}</span>
                <h2 id="cta-title" class="wb-m-h2">{{ __('landing.cta.title') }}</h2>
                <p class="wb-m-intro">{{ __('landing.cta.body') }}</p>
            </div>
            <div class="wb-m-cta__actions">
                <div class="wb-m-actions">
                    <a class="wb-button wb-button--ink" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="wb-button wb-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                </div>
                <p class="wb-m-quiet"><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
            </div>
        </div>
    </section>
@endsection
