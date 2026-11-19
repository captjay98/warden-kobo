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

    {{-- The order: the hero is the product. Headline & actions on the left, live agent conversation + approval card in an app window (phone on mobile) on the right. --}}
    <section id="order" class="ir-o" aria-labelledby="order-title">
        <div class="ir-m-wrap ir-o__grid">
            <div class="ir-o__head ir-m-enter">
                <p class="ir-label">{{ __('landing.kicker') }}</p>
                <h1 id="order-title">{{ __('landing.title') }}</h1>
                <p class="ir-m-lede">{{ __('landing.lede', $p) }}</p>
                <div class="ir-m-actions">
                    <a class="ir-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="ir-button ir-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                </div>
                <p class="ir-m-quiet"><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
                <ul class="ir-why">
                    @foreach (__('landing.why') as $w)
                        <li><b>{{ $w['title'] }}</b><span>{{ $w['body'] }}</span></li>
                    @endforeach
                </ul>
                <p class="ir-o__fact">
                    <span>{{ __('landing.fact') }}</span>
                    <span class="ir-o__badges">
                        <span class="ir-chip">{{ __('landing.sandbox') }}</span>
                        <span class="ir-muted">{{ __('landing.no_money') }}</span>
                    </span>
                </p>
            </div>

            <div class="ir-window ir-m-enter ir-m-enter--late">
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

                        <div class="ir-tool-calls">
                            <p class="ir-step"><x-wk::icon name="search" /><code class="wk-mono">{{ __('landing.window.tool_search') }}</code></p>
                            <p class="ir-step"><x-wk::icon name="search" /><code class="wk-mono">{{ __('landing.window.tool_compare') }}</code></p>
                            <p class="ir-step ir-step--result"><x-wk::icon name="check" /><span>{{ __('landing.chat.search', $p) }}</span></p>
                            <p class="ir-step"><x-wk::icon name="file-text" /><code class="wk-mono">{{ __('landing.window.tool_draft') }}</code></p>
                        </div>

                        <div class="ir-agent">
                            <small class="ir-muted">{{ __('landing.chat.agent_label', $p) }}</small>
                            <p>{{ __('landing.chat.agent') }}</p>
                        </div>
                    </div>

                    @include('partials.approval-card')
                </figure>
            </div>
        </div>
    </section>

    {{-- 01 The problem: three quiet failures, set as plain columns with a hairline rule on top. --}}
    <section id="distance" class="ir-sec" aria-labelledby="problem-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.problem.chapter') }}</span>
            </div>
            <div class="ir-chapter__body">
                <div class="ir-sec__head">
                    <p class="ir-label">{{ __('landing.problem.eyebrow') }}</p>
                    <h2 id="problem-title" class="ir-sec__title">{{ __('landing.problem.title') }}</h2>
                    <p class="ir-m-lede">{{ __('landing.problem.lede') }}</p>
                </div>
                <ul class="ir-cols">
                    @foreach (__('landing.problem.items') as $i => $item)
                        <li>
                            <span class="ir-cols__idx wk-mono">{{ __('landing.problem.chapter') }}.{{ $i + 1 }}</span>
                            <h3>{{ $item['title'] }}</h3>
                            <p>{{ $item['body'] }}</p>
                        </li>
                    @endforeach
                </ul>
                <p class="ir-answer"><x-wk::icon name="shield-check" /><span>{{ __('landing.problem.answer') }}</span></p>
            </div>
        </div>
    </section>

    {{-- 02 How an order works: asymmetric split with farm-gate code slips on the left, 6-step timeline on the right. --}}
    <section id="flow" class="ir-sec ir-sec--tint" aria-labelledby="flow-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.flow.chapter') }}</span>
            </div>
            <div class="ir-chapter__body ir-split-sec">
                <div class="ir-flow__side">
                    <div class="ir-sec__head">
                        <p class="ir-label">{{ __('landing.flow.eyebrow') }}</p>
                        <h2 id="flow-title" class="ir-sec__title">{{ __('landing.flow.title') }}</h2>
                        <p class="ir-m-lede">{{ __('landing.flow.lede') }}</p>
                    </div>
                    <div class="ir-gate-preview">
                        <p class="ir-label">{{ __('landing.flow.gate_preview.title') }}</p>
                        <p class="ir-muted">{{ __('landing.flow.gate_preview.note') }}</p>
                        <div class="ir-gate-preview__codes">
                            <div class="ir-gate-slip ir-gate-slip--ok">
                                <div class="ir-gate-slip__top">
                                    <span class="ir-gate-slip__lbl"><x-wk::icon name="circle-check" />{{ __('landing.flow.gate_preview.release_label') }}</span>
                                    <span class="ir-muted">{{ __('landing.flow.gate_preview.release_cond') }}</span>
                                </div>
                                <span class="ir-gate-slip__digits wk-mono">{{ __('landing.flow.gate_preview.release_digits') }}</span>
                            </div>
                            <div class="ir-gate-slip ir-gate-slip--no">
                                <div class="ir-gate-slip__top">
                                    <span class="ir-gate-slip__lbl"><x-wk::icon name="shield-alert" />{{ __('landing.flow.gate_preview.reject_label') }}</span>
                                    <span class="ir-muted">{{ __('landing.flow.gate_preview.reject_cond') }}</span>
                                </div>
                                <span class="ir-gate-slip__digits wk-mono">{{ __('landing.flow.gate_preview.reject_digits') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
                <ol class="ir-line">
                    @foreach (__('landing.flow.steps') as $step)
                        <li><h3>{{ $step['title'] }}</h3><p>{{ strtr($step['body'], [':catalog' => $p['catalog'], ':mill' => $p['mill'], ':driver' => $p['driver']]) }}</p></li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- 03 The lead idea, three enforcement layers, blocked-account visual (F5), and the re-check table. --}}
    <section id="drafts-only" class="ir-rule" aria-labelledby="rule-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.drafts_only.chapter') }}</span>
            </div>
            <div class="ir-chapter__body">
                <div class="ir-rule__in">
                    <div>
                        <p class="ir-label">{{ __('landing.drafts_only.kicker') }}</p>
                        <h2 id="rule-title" class="ir-rule__title">{{ __('landing.drafts_only.title') }}</h2>
                        <p class="ir-rule__body">{{ __('landing.drafts_only.lede') }}</p>
                        <p class="ir-rule__body">{{ __('landing.rule.body', $p) }}</p>
                        <p class="ir-rule__motto">{{ __('landing.rule.motto') }}</p>
                    </div>
                    <div class="ir-rule__guards">
                        <h3>{{ __('landing.drafts_only.layers_title') }}</h3>
                        <ol class="ir-layers">
                            @foreach (__('landing.drafts_only.layers') as $layer)
                                <li><b><x-wk::icon name="shield-check" />{{ $layer['name'] }}</b><span>{{ $layer['body'] }}</span></li>
                            @endforeach
                        </ol>
                    </div>
                </div>

                <div class="ir-recheck">
                    <div class="ir-recheck__left">
                        <h3>{{ __('landing.drafts_only.recheck_title') }}</h3>
                        <p class="ir-muted">{{ __('landing.drafts_only.recheck_lede') }}</p>
                        <p class="ir-muted">{{ __('landing.drafts_only.blocked') }}</p>

                        <div class="ir-blocked-demo">
                            <p class="ir-blocked-demo__kick"><x-wk::icon name="shield-alert" /><span>{{ __('landing.drafts_only.blocked_card.kick') }}</span></p>
                            <p class="ir-blocked-demo__title">{{ __('landing.drafts_only.blocked_card.title') }}</p>
                            <p class="ir-muted">{{ __('landing.drafts_only.blocked_card.cause') }}</p>
                            <div class="ir-two">
                                <div class="ir-account ir-account--old">
                                    <span class="ir-label">{{ __('landing.drafts_only.blocked_card.old_label') }}</span>
                                    <b class="wk-mono">{{ __('landing.drafts_only.blocked_card.old_acct') }}</b>
                                    <span class="ir-account__status ir-account__status--ok"><x-wk::icon name="check" />{{ __('landing.drafts_only.blocked_card.old_status') }}</span>
                                </div>
                                <div class="ir-account ir-account--new">
                                    <span class="ir-label">{{ __('landing.drafts_only.blocked_card.new_label') }}</span>
                                    <b class="wk-mono">{{ __('landing.drafts_only.blocked_card.new_acct') }}</b>
                                    <span class="ir-account__status ir-account__status--bad"><x-wk::icon name="x" />{{ __('landing.drafts_only.blocked_card.new_status') }}</span>
                                </div>
                            </div>
                            <p class="ir-blocked-demo__held">
                                <span>{{ __('landing.drafts_only.blocked_card.held_label') }}</span>
                                <b class="wk-mono">{{ __('landing.drafts_only.blocked_card.held_amount') }}</b>
                            </p>
                        </div>
                    </div>

                    <table class="ir-table">
                        <caption class="sr-only">{{ __('landing.drafts_only.recheck_title') }}</caption>
                        <thead><tr>@foreach (__('landing.drafts_only.recheck_head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach (__('landing.drafts_only.rechecks') as $row)
                                <tr><th scope="row">{{ $row['check'] }}</th><td><x-wk::status-chip kind="blocked" :label="$row['fail']" /></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- 04 Bring your own AI over MCP. --}}
    <section id="own-ai" class="ir-sec ir-sec--tint" aria-labelledby="mcp-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.mcp.chapter') }}</span>
            </div>
            <div class="ir-chapter__body ir-split-sec">
                <div class="ir-sec__head">
                    <p class="ir-label">{{ __('landing.mcp.eyebrow') }}</p>
                    <h2 id="mcp-title" class="ir-sec__title">{{ __('landing.mcp.title') }}</h2>
                    <p class="ir-m-lede">{{ __('landing.mcp.lede') }}</p>
                    <p class="ir-rule__motto">{{ __('landing.mcp.motto') }}</p>
                    <p class="ir-muted">{{ __('landing.mcp.strict') }}</p>
                    <div class="ir-mcp__lists">
                        <div class="ir-mcp__col ir-mcp__col--can">
                            <h3><x-wk::icon name="check" />{{ __('landing.mcp.can_title') }}</h3>
                            <ul>@foreach (__('landing.mcp.can') as $line)<li>{{ strtr($line, [':catalog' => $p['catalog']]) }}</li>@endforeach</ul>
                        </div>
                        <div class="ir-mcp__col ir-mcp__col--cannot">
                            <h3><x-wk::icon name="x" />{{ __('landing.mcp.cannot_title') }}</h3>
                            <ul>@foreach (__('landing.mcp.cannot') as $line)<li>{{ $line }}</li>@endforeach</ul>
                        </div>
                    </div>
                </div>
                <div class="ir-mcp">
                    <div class="ir-terminal">
                        <div class="ir-terminal__head">
                            <span class="wk-mono">.kiro/settings/mcp.json</span>
                            <span class="ir-chip">MCP · Draft-only</span>
                        </div>
                        <p class="ir-terminal__sub ir-muted">{{ __('landing.mcp.snippet_title') }}</p>
                        <pre class="ir-code" tabindex="0"><code>{{ json_encode(['mcpServers' => ['input-run' => ['url' => url('/mcp/input-run'), 'headers' => ['Authorization' => 'Bearer ${WK_MCP_TOKEN}']]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                    </div>
                    <p class="ir-muted">{{ __('landing.mcp.snippet_note') }}</p>
                    <h3 class="ir-mcp__h">{{ __('landing.mcp.tools_title') }}</h3>
                    <ul class="ir-tools">@foreach (__('landing.mcp.tools') as $tool)<li class="wk-mono">{{ $tool }}</li>@endforeach</ul>
                </div>
            </div>
        </div>
    </section>

    {{-- 05 What each person sees. Roles come from config/roles.php. --}}
    <section id="people" class="ir-sec" aria-labelledby="people-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.people.chapter') }}</span>
            </div>
            <div class="ir-chapter__body">
                <div class="ir-sec__head">
                    <p class="ir-label">{{ __('landing.people.eyebrow') }}</p>
                    <h2 id="people-title" class="ir-sec__title">{{ __('landing.people.title') }}</h2>
                    <p class="ir-m-lede">{{ __('landing.people.lede') }}</p>
                </div>
                <table class="ir-table ir-table--people">
                    <caption class="sr-only">{{ __('landing.people.title') }}</caption>
                    <thead><tr>@foreach (__('landing.people.head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach (__('landing.people.rows') as $row)
                            <tr>
                                <th scope="row">{{ \App\Support\RoleLabel::for($row['role']) }}</th>
                                <td data-label="{{ __('landing.people.head')[1] }}">{{ $row['sees'] }}</td>
                                <td data-label="{{ __('landing.people.head')[2] }}">{{ $row['can'] }}</td>
                                <td data-label="{{ __('landing.people.head')[3] }}">{{ $row['cannot'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- 06 What can go wrong: a plain table, attempt to result. --}}
    <section id="break-it" class="ir-sec ir-sec--tint" aria-labelledby="breaks-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.breaks.chapter') }}</span>
            </div>
            <div class="ir-chapter__body">
                <div class="ir-sec__head">
                    <p class="ir-label">{{ __('landing.breaks.eyebrow') }}</p>
                    <h2 id="breaks-title" class="ir-sec__title">{{ __('landing.breaks.title') }}</h2>
                    <p class="ir-m-lede">{{ __('landing.breaks.lede') }}</p>
                </div>
                <table class="ir-table ir-table--breaks">
                    <caption class="sr-only">{{ __('landing.breaks.title') }}</caption>
                    <thead><tr>@foreach (__('landing.breaks.head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach (__('landing.breaks.rows') as $row)
                            <tr><th scope="row">{{ $row['attempt'] }}</th><td>{{ $row['result'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- 07 Fees and money, in numbers that are true of the sample order. --}}
    <section id="numbers" class="ir-sec" aria-labelledby="numbers-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.money.chapter') }}</span>
            </div>
            <div class="ir-chapter__body">
                <div class="ir-numbers__top">
                    <div class="ir-sec__head">
                        <p class="ir-label">{{ __('landing.money.eyebrow') }}</p>
                        <h2 id="numbers-title" class="ir-sec__title">{{ __('landing.money.title') }}</h2>
                        <p class="ir-m-lede">{{ __('landing.money.lede') }}</p>
                    </div>
                    <p class="ir-fee"><span>{{ __('landing.money.fee_label') }}</span> <b class="wk-mono">{{ __('landing.money.fee') }}</b></p>
                </div>
                <div class="ir-ledger3">
                    @foreach (['pay', 'release', 'reject'] as $block)
                        <div>
                            <h3>{{ __('landing.money.'.$block.'_title') }}</h3>
                            @foreach (__('landing.money.'.$block) as [$label, $amount])
                                <p class="ir-money @if ($block === 'pay' && $loop->last) ir-money--total @endif"><span>{{ $label }}</span><span class="wk-mono">{{ $amount }}</span></p>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <p class="ir-muted ir-money__note">{{ __('landing.money.note') }}</p>
            </div>
        </div>
    </section>

    {{-- 08 Honesty and safety. --}}
    <section id="honest" class="ir-sec ir-sec--tint" aria-labelledby="honest-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">{{ __('landing.honest.chapter') }}</span>
            </div>
            <div class="ir-chapter__body ir-split-sec">
                <div class="ir-sec__head">
                    <p class="ir-label">{{ __('landing.honest.eyebrow') }}</p>
                    <h2 id="honest-title" class="ir-sec__title">{{ __('landing.honest.title') }}</h2>
                    <p><a class="ir-m-quiet-link" href="{{ url('/about') }}">{{ __('landing.honest.about') }}</a></p>
                </div>
                <dl class="ir-facts">
                    @foreach (__('landing.honest.items') as $item)
                        <div><dt>{{ $item['title'] }}</dt><dd>{{ strtr($item['body'], [':catalog' => $p['catalog']]) }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    {{-- FAQ: native disclosure, no script. --}}
    <section id="questions" class="ir-sec" aria-labelledby="faq-title">
        <div class="ir-m-wrap ir-chapter">
            <div class="ir-chapter__rail" aria-hidden="true">
                <span class="ir-chapter__num wk-mono">FAQ</span>
            </div>
            <div class="ir-chapter__body ir-split-sec">
                <div class="ir-sec__head">
                    <p class="ir-label">{{ __('landing.faq.eyebrow') }}</p>
                    <h2 id="faq-title" class="ir-sec__title">{{ __('landing.faq.title') }}</h2>
                </div>
                <div class="ir-faq">
                    @foreach (__('landing.faq.items') as $item)
                        <details><summary>{{ $item['q'] }}</summary><p>{{ $item['a'] }}</p></details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Closing call to action. --}}
    <section id="begin" class="ir-start" aria-labelledby="start-title">
        <div class="ir-m-wrap ir-start__in">
            <div>
                <h2 id="start-title" class="ir-rule__title">{{ __('landing.start.title') }}</h2>
                <p class="ir-m-lede">{{ __('landing.start.body') }}</p>
            </div>
            <div class="ir-start__actions">
                <div class="ir-m-actions">
                    <a class="ir-button" data-warm href="{{ route('warden-kobo.member.signup') }}">{{ __('landing.sign_up') }}</a>
                    <a class="ir-button ir-button--secondary" href="{{ route('warden-kobo.member.signin') }}">{{ __('landing.sign_in') }}</a>
                </div>
                <p class="ir-m-quiet"><a data-warm href="{{ route('warden-kobo.judge.signup') }}">{{ __('landing.judges') }}</a></p>
            </div>
        </div>
    </section>

    {{-- One unlinked line about the package. --}}
    <section id="package" class="ir-pkg" aria-labelledby="package-title">
        <div class="ir-m-wrap ir-pkg__in">
            <h2 id="package-title" class="ir-pkg__title">{{ __('landing.package.title') }}</h2>
            <p class="ir-muted">{{ __('landing.package.body') }}</p>
        </div>
    </section>
@endsection
