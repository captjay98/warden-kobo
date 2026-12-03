@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', 'Overview')
@section('content')
    <h1>Overview</h1>
    @include('wk::ops.partials.notes')
    <section class="wk-ops__kpis" aria-label="Key figures">
        @foreach ($kpis as $kpi)
            <div class="wk-ops__kpi">
                <span class="wk-ops__kpi-label">{{ $kpi->label }}</span>
                <strong class="wk-ops__kpi-value">{{ $kpi->value }}</strong>
                @if ($kpi->hint)<span class="wk-ops__hint">{{ $kpi->hint }}</span>@endif
            </div>
        @endforeach
    </section>

    <section class="wk-ops__card" aria-labelledby="integrity-h">
        <h2 id="integrity-h">Ledger integrity</h2>
        <p>
            <span class="wk-ops__badge wk-ops__badge--{{ $integrity['status'] === 'BALANCED' ? 'good' : 'bad' }}">{{ $integrity['status'] }}</span>
            Checked {{ $integrity['checked'] }} of {{ $integrity['total'] }} {{ strtolower($profile->entityPlural) }}.
        </p>
        @if ($integrity['failing'] !== [])
            <p>Out of balance:
                @foreach ($integrity['failing'] as $failRef)
                    <a href="{{ route('warden-kobo.ops.escrow', $failRef) }}">{{ $failRef }}</a>@if (! $loop->last), @endif
                @endforeach
            </p>
        @endif
        <form method="post" action="{{ route('warden-kobo.ops.verify') }}">
            @csrf
            <button type="submit" class="wk-ops__button">Re-verify</button>
        </form>
    </section>

    <section class="wk-ops__card" aria-labelledby="attention-h">
        <h2 id="attention-h">Attention queue</h2>
        @if ($attention === [])
            <p class="wk-ops__hint">Nothing needs a person right now.</p>
        @else
            <table class="wk-ops__table">
                <thead><tr><th>What</th><th>Reference</th><th>Note</th></tr></thead>
                <tbody>
                @foreach ($attention as $item)
                    <tr>
                        <td>{{ $item['kind'] }}</td>
                        <td>@if ($item['url'])<a href="{{ $item['url'] }}">{{ $item['ref'] }}</a>@else{{ $item['ref'] }}@endif</td>
                        <td>{{ $item['note'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
