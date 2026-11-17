{{-- The product panel beside an account form on a wide screen (1024px and up). Decorative sample content, so it is hidden from assistive
     technology; nothing here is a real deal. Built from the app's own ticket, code slip and money-line looks. --}}
@php($kind = $kind ?? 'ticket')
<p class="wb-m-mono-kicker">{{ __('accounts.aside.kicker') }}</p>
@if ($kind === 'codes')
    <h2 class="wb-aside__title">{{ __('accounts.aside.codes_title') }}</h2>
    <p>{{ __('accounts.aside.codes_body') }}</p>
    <div class="wb-m-slip wb-m-slip--release">
        <span class="wb-stamp wb-stamp--ok wb-m-slip__stamp">{{ __('landing.steps.3.release_stamp') }}</span>
        <p class="wb-m-slip__t">{{ __('landing.steps.3.release') }}</p>
        <p class="wb-m-slip__when">{{ __('landing.steps.3.release_when') }}</p>
        <p class="wb-m-slip__digits wk-mono">4 8 1 7</p>
    </div>
    <div class="wb-m-slip wb-m-slip--reject">
        <span class="wb-stamp wb-m-slip__stamp">{{ __('landing.steps.3.reject_stamp') }}</span>
        <p class="wb-m-slip__t">{{ __('landing.steps.3.reject') }}</p>
        <p class="wb-m-slip__when">{{ __('landing.steps.3.reject_when') }}</p>
        <p class="wb-m-slip__digits wk-mono">2 0 9 3</p>
    </div>
@else
    <h2 class="wb-aside__title">{{ __('accounts.aside.'.$kind.'_title') }}</h2>
    <p>{{ __('accounts.aside.'.$kind.'_body') }}</p>
    <div class="wb-ticket wb-m-ticket">
        <div class="wb-ticket__head"><span class="wb-ticket__title">{{ __('landing.ticket.head') }}</span><span class="wb-ticket__serial">No. WS-4821</span></div>
        <div class="wb-ticket__body">
            <span class="wb-stamp wb-stamp--ok wb-m-ticket__stamp">{{ __('landing.ticket.stamp') }}</span>
            <p class="wb-m-mono-kicker">{{ __('landing.ticket.kicker') }}</p>
            <div class="wb-m-route">
                <div><b>Jibowu</b><small>{{ __('landing.ticket.from') }}</small></div>
                <span class="wb-m-route__arrow"></span>
                <div class="wb-m-route__to"><b>Kawo</b><small>{{ __('landing.ticket.to') }}</small></div>
            </div>
        </div>
        <div class="wb-tear"></div>
        <div class="wb-ticket__copy">
            <div class="wb-m-stubside"><span>{{ __('landing.ticket.copy') }}</span><span>{{ __('landing.ticket.stub') }}</span></div>
            <div class="wb-money"><span>{{ __('landing.ticket.item') }}</span><span class="wb-amount">₦150,000</span></div>
            <div class="wb-money"><span>{{ __('landing.ticket.fee') }}</span><span class="wb-amount">₦5,000</span></div>
            <div class="wb-money wb-money--total"><span>{{ __('landing.ticket.total') }}</span><span class="wb-amount">₦155,000</span></div>
        </div>
        <div class="wb-ticket__stub"><span>{{ __('landing.sandbox') }}</span><span>{{ __('landing.no_money') }}</span></div>
    </div>
@endif
