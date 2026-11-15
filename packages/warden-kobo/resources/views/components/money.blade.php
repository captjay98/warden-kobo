@props(['kobo', 'console' => false])
@inject('display', 'WardenKobo\Ui\CurrencyDisplay')
<span class="wk-money">
    <span class="wk-money__naira wk-mono">{{ \WardenKobo\Money\NairaFormatter::format(\WardenKobo\Money\Money::kobo((int) $kobo)) }}</span>
    @if ($console || $display->showsUsd())
        <span class="wk-money__usd wk-mono">{{ \WardenKobo\Money\Fx::usdLine((int) $kobo) }}</span>
        <span class="wk-money__label">{{ \WardenKobo\Money\Fx::LABEL }}</span>
    @endif
</span>
