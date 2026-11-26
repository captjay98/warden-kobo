@props(['row', 'roleLabel', 'stateLabel' => null, 'href' => null, 'now', 'namespace' => null])
@php
    $kind = match (true) {
        $row->kind === 'invite' => 'waiting',
        $row->state === 'disputed_pending_resolution' => 'blocked',
        in_array($row->state, ['completed_released', 'completed_auto_released'], true) => 'release',
        in_array($row->state, ['rejected_in_return_transit', 'return_at_origin', 'completed_returned_refunded', 'completed_rejected_refunded', 'completed_not_returned'], true) => 'reject',
        in_array($row->state, ['resolved', 'cancelled', 'cancelled_refunded', 'expired_refunded'], true) => 'done',
        $row->state === 'funded' => 'paid',
        default => 'waiting',
    };
@endphp
<li {{ $attributes->class(['wk-deal-row']) }}>
    @if ($row->kind === 'invite')
        <p class="wk-deal-row__title">{{ $row->fromName }}</p>
        <p class="wk-deal-row__role">{{ $roleLabel }}</p>
        <p class="wk-deal-row__actions">
            <button type="button" class="wk-button" wire:click="acceptInvite({{ $row->inviteId }})">{{ __('wk::deals.accept') }}</button>
            <button type="button" class="wk-button wk-button--quiet" wire:click="declineInvite({{ $row->inviteId }})">{{ __('wk::deals.decline') }}</button>
        </p>
        @if ($row->deadline !== null)
            <p class="wk-deal-row__left"><x-wk::countdown :until="$row->deadline" :now="$now" /></p>
        @endif
    @else
        @if ($href !== null)
            <a class="wk-deal-row__title" href="{{ $href }}">{{ $row->item !== '' ? $row->item : $row->ref }}</a>
        @else
            <p class="wk-deal-row__title">{{ $row->item !== '' ? $row->item : $row->ref }}</p>
        @endif
        <p class="wk-deal-row__role">{{ $roleLabel }}</p>
        <x-wk::status-chip :kind="$kind" :label="$stateLabel ?? str_replace('_', ' ', $row->state)" />
        @if ($row->amount !== null)
            <p class="wk-deal-row__amount wk-mono">{{ $row->amount }}</p>
        @endif
        <x-wk::next-step :step="$row->next" :now="$now" :namespace="$namespace" />
    @endif
</li>
