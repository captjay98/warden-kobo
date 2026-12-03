@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', $d['ref'])
@section('content')
    <p><a href="{{ route('warden-kobo.ops.escrows') }}">All {{ strtolower($profile->entityPlural) }}</a></p>
    <h1>{{ $profile->entityLabel }} {{ $d['ref'] }}</h1>
    <p>State: <strong>{{ $d['state'] }}</strong>
        <span class="wk-ops__badge wk-ops__badge--{{ $d['balanced'] ? 'good' : 'bad' }}">{{ $d['balanced'] ? 'BALANCED' : 'DRIFT' }}</span>
        @if ($d['deadline_at']) Deadline {{ $d['deadline_at'] }} ({{ $d['deadline_kind'] }}). @endif
    </p>
    <p class="wk-ops__hint">{{ $d['verify_note'] }}</p>
    @if ($d['resolve_url'])
        <p><a class="wk-ops__button" href="{{ $d['resolve_url'] }}">{{ __('wk::ops.escrow.open_resolve') }}</a></p>
    @endif

    <section class="wk-ops__card">
        <h2>Timeline</h2>
        <table class="wk-ops__table">
            <thead><tr><th>At</th><th>Event</th><th>From</th><th>To</th><th>Actor</th><th>Detail</th></tr></thead>
            <tbody>
            @foreach ($d['events'] as $e)
                <tr>
                    <td>{{ $e['at'] }}</td><td>{{ $e['event'] }}</td><td>{{ $e['from'] }}</td><td>{{ $e['to'] }}</td><td>{{ $e['actor'] }}</td>
                    <td><details><summary>Show</summary><pre>{{ $e['result'] }}{{ $e['meta'] !== '' ? "\n".$e['meta'] : '' }}</pre></details></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <section class="wk-ops__card">
        <h2>Parties and payout accounts</h2>
        @if ($d['parties'] === [])
            <p class="wk-ops__hint">No member is attached to this {{ strtolower($profile->entityLabel) }}.</p>
        @else
            <table class="wk-ops__table">
                <thead><tr><th>Role</th><th>Name</th><th>Bank</th><th>Account ends</th><th>Fingerprint</th></tr></thead>
                <tbody>
                @foreach ($d['parties'] as $p)
                    <tr><td>{{ $p['role'] }}</td><td>{{ $p['name'] }}</td><td>{{ $p['bank'] }}</td><td>{{ $p['last4'] }}</td><td>{{ $p['fingerprint'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="wk-ops__card">
        <h2>Proofs</h2>
        @if ($d['proofs'] === [])
            <p class="wk-ops__hint">No proof was recorded.</p>
        @else
            <ul>
            @foreach ($d['proofs'] as $p)
                <li>{{ $p['kind'] }} at {{ $p['at'] }}
                    @if ($p['url'])<a href="{{ $p['url'] }}">Open</a>@else<span class="wk-ops__hint">no preview in this app</span>@endif
                    <details><summary>Details</summary><pre>{{ $p['meta'] }}</pre></details>
                </li>
            @endforeach
            </ul>
        @endif
    </section>

    <section class="wk-ops__card">
        <h2>Ledger</h2>
        @if ($d['hold'])
            <p>Hold {{ $d['hold']['status'] }}: placed {{ $d['hold']['placed'] }}, remaining {{ $d['hold']['remaining'] }}, frozen {{ $d['hold']['frozen'] }}.</p>
        @else
            <p class="wk-ops__hint">No money has been held.</p>
        @endif
        @if ($d['postings'] !== [])
            <p>Postings: @foreach ($d['postings'] as $post) #{{ $post['id'] }} {{ $post['operation'] }}@if (! $loop->last), @endif @endforeach</p>
        @endif
        @if ($d['tape'] !== [])
            <table class="wk-ops__table">
                <thead><tr><th>At</th><th>Posting</th><th>Operation</th><th>Account</th><th>Direction</th><th>Amount</th></tr></thead>
                <tbody>
                @foreach ($d['tape'] as $t)
                    <tr><td>{{ $t['at'] }}</td><td>{{ $t['posting'] }}</td><td>{{ $t['operation'] }}</td><td>{{ $t['account'] }}</td><td>{{ $t['direction'] }}</td><td>{{ $t['amount'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
