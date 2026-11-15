@props(['kind', 'label' => null])
@php($def = \WardenKobo\Ui\StatusChip::for($kind))
<span {{ $attributes->class(['wk-chip', "wk-chip--{$kind}"]) }}>
    <x-wk::icon :name="$def['icon']" />
    <span class="wk-chip__label">{{ $label ?? $def['label'] }}</span>
</span>
