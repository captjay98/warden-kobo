@props(['messages', 'hasMore' => false, 'moreHref' => null])
<section {{ $attributes->class(['wk-inbox']) }} aria-label="{{ __('wk::deals.inbox') }}">
    <p class="wk-note">{{ __('wk::accounts.simulated') }}</p>
    @if (count($messages) === 0)
        <p class="wk-inbox__empty">{{ __('wk::deals.no_messages') }}</p>
    @else
        <ul class="wk-inbox__list">
            @foreach ($messages as $message)
                <li class="wk-inbox__message{{ $message->unread ? ' wk-inbox__message--unread' : '' }}">
                    <p class="wk-inbox__meta wk-mono">
                        <time datetime="{{ $message->delivered_at }}">{{ \Illuminate\Support\Carbon::parse($message->delivered_at)->format('D g:i a') }}</time>
                        @if ($message->unread)
                            <span class="wk-inbox__new"><x-wk::icon name="message-square" /><span>{{ __('wk::deals.new') }}</span></span>
                        @endif
                    </p>
                    <p class="wk-inbox__body">{{ $message->body }}</p>
                </li>
            @endforeach
        </ul>
    @endif
    @if ($hasMore && $moreHref !== null)
        <a class="wk-tap" href="{{ $moreHref }}">{{ __('wk::deals.older') }}</a>
    @endif
</section>
