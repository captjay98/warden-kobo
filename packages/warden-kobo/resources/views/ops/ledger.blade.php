@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', __('wk::ops.ledger.title'))
@section('content')
    <h1>{{ __('wk::ops.ledger.title') }}</h1>
    @include('wk::ops.partials.notes')
    @if ($summary)
        <section class="wk-ops__card" aria-labelledby="sum-h">
            <h2 id="sum-h">{{ __('wk::ops.ledger.summary') }}</h2>
            <p>{{ __('wk::ops.ledger.holds', ['count' => $summary['holds']['count'], 'remaining' => $summary['holds']['remaining']]) }}</p>
            <table class="wk-ops__table">
                <thead><tr><th>{{ __('wk::ops.ledger.kind') }}</th><th>{{ __('wk::ops.ledger.accounts') }}</th><th>{{ __('wk::ops.ledger.credits') }}</th><th>{{ __('wk::ops.ledger.debits') }}</th></tr></thead>
                <tbody>
                @foreach ($summary['accounts'] as $a)
                    <tr><td>{{ $a['kind'] }}</td><td>{{ $a['accounts'] }}</td><td class="wk-ops__amount">{{ $a['credit'] }}</td><td class="wk-ops__amount">{{ $a['debit'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @endif
    <form method="get" action="{{ route('warden-kobo.ops.ledger') }}" class="wk-ops__filters">
        <label>{{ __('wk::ops.ledger.reference') }} <input type="search" name="deal" value="{{ $f['deal'] }}" maxlength="12"></label>
        <label>{{ __('wk::ops.ledger.kind') }}
            <select name="kind"><option value="">{{ __('wk::ops.any') }}</option>
                @foreach ($kinds as $k)<option value="{{ $k }}" @selected($f['kind'] === $k)>{{ $k }}</option>@endforeach
            </select>
        </label>
        <label>{{ __('wk::ops.ledger.direction') }}
            <select name="direction"><option value="">{{ __('wk::ops.any') }}</option>
                @foreach (['debit', 'credit'] as $d)<option value="{{ $d }}" @selected($f['direction'] === $d)>{{ $d }}</option>@endforeach
            </select>
        </label>
        <label>{{ __('wk::ops.ledger.operation') }} <input type="search" name="operation" value="{{ $f['operation'] }}" maxlength="60"></label>
        <label>{{ __('wk::ops.ledger.from') }} <input type="date" name="from" value="{{ $f['from'] }}"></label>
        <label>{{ __('wk::ops.ledger.to') }} <input type="date" name="to" value="{{ $f['to'] }}"></label>
        <button type="submit" class="wk-ops__button">{{ __('wk::ops.ledger.filter') }}</button>
        <a class="wk-ops__button" href="{{ route('warden-kobo.ops.ledger.export', array_filter($f)) }}">{{ __('wk::ops.ledger.export') }}</a>
    </form>
    @if ($rows === [])
        <p class="wk-ops__hint">{{ __('wk::ops.ledger.none') }}</p>
    @else
        <div class="wk-ops__card">
            <table class="wk-ops__table">
                <thead><tr><th>{{ __('wk::ops.ledger.at') }}</th><th>{{ __('wk::ops.ledger.posting') }}</th><th>{{ __('wk::ops.ledger.operation') }}</th><th>{{ __('wk::ops.ledger.account') }}</th><th>{{ __('wk::ops.ledger.direction') }}</th><th>{{ __('wk::ops.ledger.amount') }}</th></tr></thead>
                <tbody>
                @foreach ($rows as $r)
                    <tr><td>{{ $r['at'] }}</td><td>{{ $r['posting'] }}</td><td>{{ $r['operation'] }}</td><td>{{ $r['account'] }}</td><td>{{ $r['direction'] }}</td><td class="wk-ops__amount">{{ $r['amount'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
