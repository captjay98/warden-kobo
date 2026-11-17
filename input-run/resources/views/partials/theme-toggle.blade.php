{{-- Icon-only: one button cycles System (monitor), Light (sun), Dark (moon). /js/ir-theme.js remembers the choice, keeps data-choice,
     the accessible name and the tooltip in step; the icon shown is picked by data-choice in app.css. --}}
<button type="button" class="ir-theme" data-ir-theme-toggle data-choice="system"
    aria-label="{{ __('theme.system') }}" title="{{ __('theme.system') }}"
    data-label-system="{{ __('theme.system') }}" data-label-light="{{ __('theme.light') }}" data-label-dark="{{ __('theme.dark') }}">
    <span class="ir-theme__i ir-theme__i--system"><x-wk::icon name="monitor" /></span>
    <span class="ir-theme__i ir-theme__i--light"><x-wk::icon name="sun" /></span>
    <span class="ir-theme__i ir-theme__i--dark"><x-wk::icon name="moon" /></span>
</button>
