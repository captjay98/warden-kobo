@props(['count'])
@if ($count > 0)
    <span {{ $attributes->class(['wk-badge', 'wk-mono']) }} aria-label="{{ trans_choice('wk::deals.unread', $count, ['count' => $count]) }}"><span aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span></span>
@endif
