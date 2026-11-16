@props(['extra' => null])
{{-- One line: the sandbox note and the link to the About this demo page, which holds the honesty notes (R17.1 to R17.3). An app may add a short phrase in the slot. --}}
<footer {{ $attributes->class(['wk-sandbox-footer']) }}>
    <p>Sandbox demo: no real money moves. {{ $slot }} <a href="{{ url('/about') }}">About this demo</a></p>
</footer>
