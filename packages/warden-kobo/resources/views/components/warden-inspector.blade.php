@props(['inspection', 'origin' => null, 'originLine' => null])
<section {{ $attributes->class(['wk-inspector']) }} aria-label="Warden inspector">
    @if ($origin !== null)
        <p class="wk-inspector__origin">Origin: <span class="wk-mono">{{ $origin }}</span>@if ($originLine !== null) {{ $originLine }}@endif</p>
    @endif
    <dl class="wk-inspector__hashes">
        <dt>Payload hash</dt><dd class="wk-mono">{{ $inspection['payload_hash'] }}</dd>
        <dt>Approved hash</dt><dd class="wk-mono">{{ $inspection['approved_hash'] }}</dd>
    </dl>
    <ul class="wk-inspector__checks">
        @foreach ($inspection['checks'] as $check)
            <li>
                <x-wk::status-chip :kind="$check['ok'] ? 'done' : 'blocked'" />
                <span>{{ $check['label'] }}</span>
            </li>
        @endforeach
    </ul>
</section>
