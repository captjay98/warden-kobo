@props(['inspection', 'origin' => null, 'originLine' => null])
@php
    $approved = (string) $inspection['approved_hash'];
    $payload = (string) $inspection['payload_hash'];
    $isApproved = preg_match('/^[0-9a-f]{64}$/', $approved) === 1;
    $matches = $isApproved && hash_equals($approved, $payload);
    $drafter = match ($origin) {
        'mcp' => 'your AI',
        'app_agent' => "the app's agent",
        'app' => 'the app',
        default => null,
    };
@endphp
<section {{ $attributes->class(['wk-inspector']) }} aria-label="Warden inspector">
    @if ($drafter !== null)
        <p class="wk-inspector__origin">Drafted by: <b>{{ $drafter }}</b>@if ($originLine !== null) {{ $originLine }}@endif</p>
    @endif
    {{-- A plain line first. The full 64-character hash is printed once; two rows only when they differ. --}}
    @if (! $isApproved)
        <p class="wk-inspector__verdict">Not approved yet</p>
        <dl class="wk-inspector__hashes"><dt>Payload hash</dt><dd class="wk-mono">{{ $payload }}</dd></dl>
    @elseif ($matches)
        <p class="wk-inspector__verdict">Approved fingerprint matches</p>
        <dl class="wk-inspector__hashes"><dt>Payload hash</dt><dd class="wk-mono">{{ $payload }}</dd></dl>
    @else
        <p class="wk-inspector__verdict">Approved fingerprint does not match</p>
        <dl class="wk-inspector__hashes">
            <dt>Payload hash</dt><dd class="wk-mono">{{ $payload }}</dd>
            <dt>Approved hash</dt><dd class="wk-mono">{{ $approved }}</dd>
        </dl>
    @endif
    <ul class="wk-inspector__checks">
        @foreach ($inspection['checks'] as $check)
            <li>
                <x-wk::status-chip :kind="$check['ok'] ? 'done' : 'blocked'" />
                <span>{{ $check['label'] }}</span>
            </li>
        @endforeach
    </ul>
</section>
