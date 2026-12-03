@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', __('wk::ops.warden.title'))
@section('content')
    <h1>{{ __('wk::ops.warden.title') }}</h1>
    @include('wk::ops.partials.notes')
    <section class="wk-ops__card" aria-labelledby="dr-h">
        <h2 id="dr-h">{{ __('wk::ops.warden.drafts') }}</h2>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.warden.reference') }}</th><th>{{ __('wk::ops.warden.status') }}</th><th>{{ __('wk::ops.warden.origin') }}</th><th>{{ __('wk::ops.warden.payload_hash') }}</th><th>{{ __('wk::ops.warden.approved_hash') }}</th><th>{{ __('wk::ops.warden.check') }}</th><th>{{ __('wk::ops.warden.expires') }}</th></tr></thead>
            <tbody>
            @forelse ($drafts as $d)
                <tr>
                    <td>{{ $d['ref'] }}</td><td>{{ __('wk::ops.warden.status_'.strtolower($d['status'])) }}</td><td>{{ $d['origin'] }}</td>
                    <td><code>{{ $d['payload_hash'] }}</code></td><td><code>{{ $d['approved_hash'] }}</code></td>
                    <td>@if ($d['hash_check'] === 'MISMATCH')<span class="wk-ops__badge wk-ops__badge--bad">{{ __('wk::ops.warden.mismatch') }}</span>@elseif ($d['hash_check'] === 'MATCH')<span class="wk-ops__badge wk-ops__badge--good">{{ __('wk::ops.warden.match') }}</span>@else {{ __('wk::ops.na') }} @endif</td>
                    <td>{{ $d['expires_at'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('wk::ops.warden.no_drafts') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="wk-ops__card" aria-labelledby="mcp-h">
        <h2 id="mcp-h">{{ __('wk::ops.warden.mcp') }}</h2>
        <p class="wk-ops__hint">{{ __('wk::ops.digits_note') }}</p>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.warden.at') }}</th><th>{{ __('wk::ops.warden.origin') }}</th><th>{{ __('wk::ops.warden.name') }}</th><th>{{ __('wk::ops.warden.outcome') }}</th><th>{{ __('wk::ops.warden.arguments') }}</th><th>{{ __('wk::ops.warden.result') }}</th></tr></thead>
            <tbody>
            @forelse ($calls as $m)
                <tr><td>{{ $m['at'] }}</td><td>{{ $m['origin'] }} / {{ $m['server'] }}</td><td>{{ $m['kind'] }} {{ $m['name'] }}</td><td>{{ $m['outcome'] }}</td><td><pre>{{ $m['arguments'] }}</pre></td><td><pre>{{ $m['result'] }}</pre></td></tr>
            @empty
                <tr><td colspan="6">{{ __('wk::ops.warden.no_calls') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="wk-ops__card" aria-labelledby="hs-h">
        <h2 id="hs-h">{{ __('wk::ops.warden.heist') }}</h2>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.warden.at') }}</th><th>{{ __('wk::ops.warden.move') }}</th><th>{{ __('wk::ops.warden.reply') }}</th><th>{{ __('wk::ops.warden.rows_written') }}</th><th>{{ __('wk::ops.warden.vault') }}</th><th>{{ __('wk::ops.warden.naive_took') }}</th><th>{{ __('wk::ops.warden.stolen') }}</th></tr></thead>
            <tbody>
            @forelse ($heist as $h)
                <tr><td>{{ $h['at'] }}</td><td>{{ $h['move'] }}</td><td>{{ $h['reply'] }}</td><td>{{ $h['rows_written'] }}</td><td>{{ $h['vault'] }}</td><td>{{ $h['naive_took'] }}</td><td>{{ $h['stolen'] }}</td></tr>
            @empty
                <tr><td colspan="7">{{ __('wk::ops.warden.no_attempts') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection
