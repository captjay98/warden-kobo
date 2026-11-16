<header class="ir-bar">
    <a class="ir-bar__brand" href="/">
        <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
        <span>InputRun</span>
    </a>
    <div class="ir-bar__tools">
        <a class="ir-bar__link" href="{{ config('app.other_app_url', '#') }}">WaybillSafe</a>
        @include('partials.theme-toggle')
    </div>
</header>
@php($member = auth()->user() instanceof \WardenKobo\Auth\WkUser && auth()->user()->kind === 'member' ? auth()->user() : null)
@if ($member !== null)
    <nav class="ir-nav" aria-label="{{ __('accounts.nav.label') }}">
        <a href="/orders" @if (request()->is('orders')) aria-current="page" @endif><x-wk::icon name="file-text" />{{ __('accounts.nav.my_orders') }}</a>
        <a href="/inbox" @if (request()->is('inbox')) aria-current="page" @endif><x-wk::icon name="message-square" />{{ __('accounts.nav.inbox') }}<x-wk::unread-badge :count="app(\WardenKobo\Inbox\Inbox::class)->unreadCount($member)" /></a>
        <a href="/drivers" @if (request()->is('drivers')) aria-current="page" @endif><x-wk::icon name="truck" />{{ __('accounts.nav.drivers') }}</a>
        <a href="/profile" @if (request()->is('profile')) aria-current="page" @endif><x-wk::icon name="user" />{{ __('accounts.nav.account') }}</a>
    </nav>
@endif
