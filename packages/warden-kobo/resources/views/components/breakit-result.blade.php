@props(['title', 'naiveLabel', 'naiveKobo', 'naiveNote', 'wardenLabel', 'wardenKobo', 'wardenReason', 'wardenRows' => [], 'wardenOk' => true])
@php($fmt = fn (int $kobo) => \WardenKobo\Money\NairaFormatter::forRole($kobo))
{{-- One Break It result: two columns, one big balance each, readable from across a room. Wrong is red and says so in words; correct is green and says so in words. --}}
<section {{ $attributes->class(['wk-breakit__result']) }} aria-label="{{ $title }} result">
    <h3>{{ $title }}</h3>
    <div class="wk-breakit__cols">
        <div class="wk-breakit__col wk-breakit__col--naive">
            <x-wk::status-chip kind="blocked" label="Naive wallet: wrong" />
            <p class="wk-breakit__label">{{ $naiveLabel }}</p>
            <p class="wk-breakit__big wk-mono">{{ $fmt((int) $naiveKobo) }}</p>
            <p class="wk-breakit__kobo wk-mono">{{ \WardenKobo\Money\NairaFormatter::forLedger((int) $naiveKobo) }}</p>
            <p class="wk-breakit__reason">{{ $naiveNote }}</p>
        </div>
        <div class="wk-breakit__col wk-breakit__col--warden">
            <x-wk::status-chip :kind="$wardenOk ? 'done' : 'blocked'" :label="$wardenOk ? 'Warden + Kobo: correct' : 'Warden + Kobo: did not refuse'" />
            <p class="wk-breakit__label">{{ $wardenLabel }}</p>
            <p class="wk-breakit__big wk-mono">{{ $fmt((int) $wardenKobo) }}</p>
            <p class="wk-breakit__kobo wk-mono">{{ \WardenKobo\Money\NairaFormatter::forLedger((int) $wardenKobo) }}</p>
            <p class="wk-breakit__reason">{{ $wardenReason }}</p>
            @if (count($wardenRows) > 0)
                <ul class="wk-breakit__rows">@foreach ($wardenRows as $row)<li class="wk-mono">{{ $row }}</li>@endforeach</ul>
            @endif
        </div>
    </div>
</section>
