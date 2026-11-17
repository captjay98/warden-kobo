{{-- The short product panel beside account forms: what you are signing up to approve. Decorative copy, shown from 1024px. --}}
<aside class="ir-product" aria-label="{{ __('accounts.panel.label') }}">
    <p class="ir-label">{{ __('accounts.panel.kicker') }}</p>
    <h2>{{ __('accounts.panel.title') }}</h2>
    <p class="ir-muted">{{ __('accounts.panel.body') }}</p>
    @include('partials.approval-card')
    <p class="ir-muted">{{ __('accounts.panel.note') }}</p>
</aside>
