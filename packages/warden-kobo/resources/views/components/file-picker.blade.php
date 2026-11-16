@props(['id', 'model', 'label', 'accept' => 'image/jpeg,image/png', 'button' => 'Choose photo', 'empty' => 'No photo chosen yet'])
{{-- A styled file picker (one real input, visually hidden but focusable). The label is a full-size button (the app sets the target size); the chosen file name is announced. Structure only. --}}
<div {{ $attributes->class(['wk-file']) }} x-data="{ name: '' }">
    <p class="wk-file__label" id="{{ $id }}-label">{{ $label }}</p>
    <input id="{{ $id }}" class="wk-file__input" type="file" accept="{{ $accept }}" wire:model="{{ $model }}" aria-labelledby="{{ $id }}-label {{ $id }}-button" aria-describedby="{{ $id }}-name" x-on:change="name = $event.target.files.length ? $event.target.files[0].name : ''">
    <label for="{{ $id }}" id="{{ $id }}-button" class="wk-file__button"><x-wk::icon name="file-text" /> <span>{{ $button }}</span></label>
    <p class="wk-file__name wk-mono" id="{{ $id }}-name" aria-live="polite" x-text="name ? 'Chosen: ' + name : '{{ $empty }}'">{{ $empty }}</p>
</div>
