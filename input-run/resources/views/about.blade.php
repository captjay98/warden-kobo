@extends('layouts.app')
@section('title', __('about.title'))
@section('content')
    @php
        $p = [
            'farmer' => \App\Support\RoleLabel::inSentence('approver'),
            'mill' => \App\Support\RoleLabel::inSentence('seller'),
            'driver' => \App\Support\RoleLabel::inSentence('carrier'),
            'agent' => \App\Support\RoleLabel::inSentence('proposer'),
            'catalog' => config('inputrun.catalog_label'),
        ];
        $sub = [':catalog' => $p['catalog'], ':mill' => $p['mill'], ':driver' => $p['driver'], ':farmer' => $p['farmer'], ':agent' => $p['agent']];
    @endphp
    <div class="ir-page">
        <section class="ir-ticket ir-stack ir-page__main ir-primary ir-about" aria-labelledby="about-title">
            <h1 id="about-title">{{ __('about.title') }}</h1>
            <p>{{ __('about.sandbox') }}</p>
            <x-wk::honesty-notes>
                <li>{{ config('inputrun.catalog_label') }}: prices and suppliers are made up for this demo.</li>
            </x-wk::honesty-notes>

            <nav aria-label="{{ __('about.toc_label') }}">
                <ul class="ir-about-toc">
                    @foreach (__('about.toc') as $id => $label)
                        <li><a href="#{{ $id }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <h2 id="flow">{{ __('about.flow.title') }}</h2>
            <p>{{ __('about.flow.lede') }}</p>
            <ol class="ir-line">
                @foreach (__('about.flow.steps') as $step)
                    <li><h3>{{ $step['title'] }}</h3><p>{{ strtr($step['body'], $sub) }}</p></li>
                @endforeach
            </ol>

            <h2 id="rule">{{ __('about.drafts_only.title') }}</h2>
            <p>{{ __('about.drafts_only.lede') }}</p>
            <p>{{ strtr(__('landing.rule.body'), $sub) }}</p>
            <p><b>{{ __('about.rule_motto') }}</b></p>
            <h3>{{ __('about.drafts_only.layers_title') }}</h3>
            <ol class="ir-layers">
                @foreach (__('about.drafts_only.layers') as $layer)
                    <li><b><x-wk::icon name="shield-check" />{{ $layer['name'] }}</b><span>{{ $layer['body'] }}</span></li>
                @endforeach
            </ol>
            <h3>{{ __('about.drafts_only.recheck_title') }}</h3>
            <p>{{ __('about.drafts_only.recheck_lede') }} {{ __('about.drafts_only.blocked') }}</p>
            <table class="ir-table">
                <caption class="sr-only">{{ __('about.drafts_only.recheck_title') }}</caption>
                <thead><tr>@foreach (__('about.drafts_only.recheck_head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach (__('about.drafts_only.rechecks') as $row)
                        <tr><th scope="row">{{ $row['check'] }}</th><td><x-wk::status-chip kind="blocked" :label="$row['fail']" /></td></tr>
                    @endforeach
                </tbody>
            </table>

            <h2 id="own-ai">{{ __('about.mcp.title') }}</h2>
            <p>{{ __('about.mcp.lede') }} {{ __('about.mcp.strict') }}</p>
            <div class="ir-mcp__lists">
                <div class="ir-mcp__col ir-mcp__col--can">
                    <h3><x-wk::icon name="check" />{{ __('about.mcp.can_title') }}</h3>
                    <ul>@foreach (__('about.mcp.can') as $line)<li>{{ strtr($line, $sub) }}</li>@endforeach</ul>
                </div>
                <div class="ir-mcp__col ir-mcp__col--cannot">
                    <h3><x-wk::icon name="x" />{{ __('about.mcp.cannot_title') }}</h3>
                    <ul>@foreach (__('about.mcp.cannot') as $line)<li>{{ $line }}</li>@endforeach</ul>
                </div>
            </div>
            <div class="ir-terminal">
                <div class="ir-terminal__head">
                    <span class="wk-mono">.kiro/settings/mcp.json</span>
                    <span class="ir-chip">MCP · Draft-only</span>
                </div>
                <p class="ir-terminal__sub ir-muted">{{ __('about.mcp.snippet_title') }}</p>
                <pre class="ir-code" tabindex="0"><code>{{ json_encode(['mcpServers' => ['input-run' => ['url' => url('/mcp/input-run'), 'headers' => ['Authorization' => 'Bearer ${WK_MCP_TOKEN}']]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
            </div>
            <p class="ir-muted">{{ __('about.mcp.snippet_note') }}</p>
            <h3>{{ __('about.mcp.tools_title') }}</h3>
            <ul class="ir-tools">@foreach (__('about.mcp.tools') as $tool)<li class="wk-mono">{{ $tool }}</li>@endforeach</ul>

            <h2 id="people">{{ __('about.people.title') }}</h2>
            <p>{{ __('about.people.lede') }}</p>
            <table class="ir-table ir-table--people">
                <caption class="sr-only">{{ __('about.people.title') }}</caption>
                <thead><tr>@foreach (__('about.people.head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach (__('about.people.rows') as $row)
                        <tr>
                            <th scope="row">{{ \App\Support\RoleLabel::for($row['role']) }}</th>
                            <td data-label="{{ __('about.people.head')[1] }}">{{ $row['sees'] }}</td>
                            <td data-label="{{ __('about.people.head')[2] }}">{{ $row['can'] }}</td>
                            <td data-label="{{ __('about.people.head')[3] }}">{{ $row['cannot'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <h2 id="breaks">{{ __('about.breaks.title') }}</h2>
            <p>{{ __('about.breaks.lede') }}</p>
            <table class="ir-table ir-table--breaks">
                <caption class="sr-only">{{ __('about.breaks.title') }}</caption>
                <thead><tr>@foreach (__('about.breaks.head') as $h)<th scope="col">{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach (__('about.breaks.rows') as $row)
                        <tr><th scope="row">{{ $row['attempt'] }}</th><td>{{ $row['result'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>

            <h2 id="money">{{ __('about.money.title') }}</h2>
            <p>{{ __('about.money.lede') }} <span class="ir-fee">{{ __('about.money.fee_label') }} <b class="wk-mono">{{ __('about.money.fee') }}</b></span></p>
            <div class="ir-ledger3">
                @foreach (['pay', 'release', 'reject'] as $block)
                    <div>
                        <h3>{{ __('about.money.'.$block.'_title') }}</h3>
                        @foreach (__('about.money.'.$block) as [$label, $amount])
                            <p class="ir-money @if ($block === 'pay' && $loop->last) ir-money--total @endif"><span>{{ $label }}</span><span class="wk-mono">{{ $amount }}</span></p>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <p class="ir-muted">{{ __('about.money.note') }}</p>

            <h2 id="honest">{{ __('about.honest.title') }}</h2>
            <dl class="ir-facts">
                @foreach (__('about.honest.items') as $item)
                    <div><dt>{{ $item['title'] }}</dt><dd>{{ strtr($item['body'], $sub) }}</dd></div>
                @endforeach
            </dl>

            <h2 id="faq">{{ __('about.faq.title') }}</h2>
            <div class="ir-faq">
                @foreach (__('about.faq.items') as $item)
                    <details><summary>{{ $item['q'] }}</summary><p>{{ $item['a'] }}</p></details>
                @endforeach
            </div>
        </section>
        <aside class="ir-page__side" aria-label="{{ __('landing.package.title') }}">
            <div class="ir-card">
                <h2>{{ __('landing.package.title') }}</h2>
                <p class="ir-muted">{{ __('landing.package.body') }}</p>
            </div>
        </aside>
    </div>
@endsection
