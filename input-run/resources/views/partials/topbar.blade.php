{{-- Site header v3 (screens.md H2 to H4): logo left, a member's nav centred, Sign in / Sign up and the theme toggle right. A page with
     no nav keeps logo left and actions right at every width; below 900px a member's nav moves into the Menu panel (/js/site-menu.js). --}}
@php
    $member = auth()->user() instanceof \WardenKobo\Auth\WkUser && auth()->user()->kind === 'member' ? auth()->user() : null;
    $links = $member === null ? [] : [
        ['/orders', 'orders', 'file-text', __('accounts.nav.my_orders')],
        ['/inbox', 'inbox', 'message-square', __('accounts.nav.inbox')],
        ['/drivers', 'drivers', 'truck', __('accounts.nav.drivers')],
        ['/profile', 'profile', 'user', __('accounts.nav.account')],
    ];
    $unread = $member === null ? 0 : app(\WardenKobo\Inbox\Inbox::class)->unreadCount($member);
@endphp
<header class="ir-bar ir-hd ir-hd__row{{ $member !== null ? ' ir-hd--menu' : '' }}">
    <a class="ir-bar__brand" href="/">
        <span class="ir-bar__logo"><x-wk::icon name="truck" /></span>
        <span>InputRun</span>
    </a>
    @if ($member !== null)
        <nav class="ir-hd__nav" aria-label="{{ __('accounts.nav.label') }}">
            @foreach ($links as [$href, $path, $icon, $label])
                <a href="{{ $href }}" @if (request()->is($path)) aria-current="page" @endif><x-wk::icon :name="$icon" />{{ $label }}@if ($path === 'inbox')<x-wk::unread-badge :count="$unread" />@endif</a>
            @endforeach
        </nav>
    @endif
    <div class="ir-hd__actions">
        <x-wk::auth-links />
        @if ($member !== null)
            <button type="button" class="ir-hd__menu" data-wk-menu-button aria-expanded="false" aria-controls="wk-site-menu" aria-label="{{ __('accounts.nav.menu') }}"><x-wk::icon name="menu" /></button>
        @endif
        @include('partials.theme-toggle')
    </div>
    @if ($member !== null)
        <div class="ir-hd__panel" id="wk-site-menu" role="dialog" aria-modal="true" aria-label="{{ __('accounts.nav.menu') }}" hidden>
            <div class="ir-hd__panelbar">
                <a class="ir-bar__brand" href="/"><span class="ir-bar__logo"><x-wk::icon name="truck" /></span><span>InputRun</span></a>
                <button type="button" class="ir-hd__close" data-wk-menu-close aria-label="{{ __('accounts.nav.menu_close') }}"><x-wk::icon name="x" /></button>
            </div>
            <nav class="ir-hd__panelnav" aria-label="{{ __('accounts.nav.menu') }}">
                @foreach ($links as [$href, $path, $icon, $label])
                    <a href="{{ $href }}" @if (request()->is($path)) aria-current="page" @endif><x-wk::icon :name="$icon" />{{ $label }}@if ($path === 'inbox')<x-wk::unread-badge :count="$unread" />@endif</a>
                @endforeach
            </nav>
        </div>
    @endif
</header>
