@props(['hash'])
@php($short = \WardenKobo\Warden\Canonical::shortHash($hash))
<span class="wk-fingerprint">
    <span class="wk-fingerprint__label" aria-hidden="true">Deal fingerprint</span>
    <span class="wk-fingerprint__hash wk-mono" aria-hidden="true">{{ $short }}</span>
    <span class="sr-only">Deal fingerprint: {{ implode(' ', str_split(substr($hash, 0, 8))) }} ... {{ implode(' ', str_split(substr($hash, -8))) }}</span>
</span>
