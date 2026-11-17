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
    {{-- A plain line and the three check pills first. The full 64-character hash stays in the inspector behind "Show hash"
         (open by default when the fingerprints differ, because that is the case a judge must see). --}}
    <div x-data="{ hash: {{ $isApproved && ! $matches ? 'true' : 'false' }} }">
        @if (! $isApproved)
            <p class="wk-inspector__verdict">Not approved yet</p>
        @elseif ($matches)
            <p class="wk-inspector__verdict">Approved fingerprint matches</p>
        @else
            <p class="wk-inspector__verdict">Approved fingerprint does not match</p>
        @endif
        <ul class="wk-inspector__checks">
            @foreach ($inspection['checks'] as $check)
                <li>
                    <x-wk::status-chip :kind="$check['ok'] ? 'done' : 'blocked'" />
                    <span>{{ $check['label'] }}</span>
                </li>
            @endforeach
        </ul>
        <button type="button" class="wk-inspector__toggle" x-on:click="hash = ! hash" x-bind:aria-expanded="hash" aria-controls="wk-inspector-hash">
            <span x-text="hash ? 'Hide hash' : 'Show hash'">Show hash</span>
        </button>
        <dl id="wk-inspector-hash" class="wk-inspector__hashes" x-show="hash" @if (! ($isApproved && ! $matches)) x-cloak @endif>
            <dt>Payload hash</dt><dd class="wk-mono">{{ $payload }}</dd>
            @if ($isApproved && ! $matches)
                <dt>Approved hash</dt><dd class="wk-mono">{{ $approved }}</dd>
            @endif
        </dl>
    </div>
</section>
