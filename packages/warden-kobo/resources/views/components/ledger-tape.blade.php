@props(['rows'])
@inject('display', 'WardenKobo\Ui\CurrencyDisplay')
<table {{ $attributes->class(['wk-ledger-tape']) }}>
    <caption class="sr-only">Ledger tape</caption>
    <thead><tr><th scope="col">Time</th><th scope="col">Account</th><th scope="col">Side</th><th scope="col">Amount</th></tr></thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                <td class="wk-mono">{{ $row['at'] }}</td>
                <td class="wk-mono">{{ $row['account'] }}</td>
                <td>{{ $row['direction'] }}</td>
                <td class="wk-mono">{{ \WardenKobo\Money\NairaFormatter::forLedger((int) $row['amount_minor']) }}@if ($display->showsUsd()) <span class="wk-money__usd">{{ \WardenKobo\Money\Fx::usdLine((int) $row['amount_minor']) }}</span>@endif</td>
            </tr>
        @endforeach
    </tbody>
</table>
