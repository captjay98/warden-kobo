@props(['events'])
<ol {{ $attributes->class(['wk-deal-timeline']) }}>
    @foreach ($events as $event)
        <li>
            <span class="wk-mono">{{ $event['at'] }}</span>
            <span>{{ $event['event'] }}</span>
            <span>{{ $event["from"] }} &rarr; {{ $event["to"] }}</span>
        </li>
    @endforeach
</ol>
