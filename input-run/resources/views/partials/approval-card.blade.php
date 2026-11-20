{{-- The exact-order approval card as plain HTML: the landing hero and the product panel beside the account forms. Words from lang/en/landing.php, role labels from config/roles.php. --}}
@php
    $p = [
        'farmer' => \App\Support\RoleLabel::inSentence('approver'),
        'mill' => \App\Support\RoleLabel::inSentence('seller'),
        'agent' => \App\Support\RoleLabel::inSentence('proposer'),
        'catalog' => config('inputrun.catalog_label'),
    ];
@endphp
<div class="ir-approve">
    <div class="ir-approve__order">
        <p class="ir-label">{{ __('landing.approve.heading', $p) }} <span class="wk-chip wk-chip--waiting"><x-wk::icon name="hourglass" />{{ __('landing.approve.draft_chip') }}</span></p>
        <p class="ir-approve__state">{{ __('landing.approve.state_note') }}</p>
        <p class="ir-money"><span>{{ __('landing.approve.item') }}</span><span class="wk-mono">₦182,000</span></p>
        <p class="ir-money"><span>{{ __('landing.approve.delivery') }}</span><span class="wk-mono">₦5,000</span></p>
        <p class="ir-money ir-money--total"><span>{{ __('landing.approve.total') }}</span><span class="wk-mono">₦187,000</span></p>
        <div class="ir-meter" aria-hidden="true"><span class="ir-approve__meter-fill"></span></div>
        @unless ($compact ?? false)<p class="ir-muted">{{ __('landing.approve.limit') }}</p>@endunless
        <p class="ir-muted">{{ __('landing.approve.prices', $p) }}</p>
    </div>
    <div class="ir-approve__act">
        <p class="ir-payee">{{ __('landing.approve.payee') }} · <b class="wk-mono">Sample Bank ••••4417</b></p>
        <p class="ir-m-fp"><span>{{ __('landing.approve.fingerprint') }}</span> <span class="wk-mono">3f9a 71c0 … 0b2e c21e</span></p>
        <p class="ir-approve__button">{{ __('landing.approve.button') }}</p>
        @unless ($compact ?? false)<p class="ir-muted">{{ __('landing.approve.only', $p) }}</p>@endunless
    </div>
</div>
