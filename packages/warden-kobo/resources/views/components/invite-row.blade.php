@props(['invite', 'roleLabel', 'now'])
<li {{ $attributes->class(['wk-deal-row', 'wk-invite-row']) }}>
    <p class="wk-deal-row__title">{{ $invite->fromName }}</p>
    <p class="wk-deal-row__role">{{ $roleLabel }}</p>
    @if (! empty($invite->summary))
        <p class="wk-invite-row__summary wk-mono">{{ $invite->summary }}</p>
    @endif
    <x-wk::status-chip kind="waiting" :label="__('wk::deals.invited')" />
    @if ($invite->deadline !== null)
        <p class="wk-deal-row__left"><x-wk::countdown :until="$invite->deadline" :now="$now" /></p>
    @endif
    <p class="wk-deal-row__actions">
        <button type="button" class="wk-button wk-tap" wire:click="acceptInvite({{ $invite->inviteId }})">{{ __('wk::deals.accept') }}</button>
        <button type="button" class="wk-button wk-button--quiet wk-tap" wire:click="declineInvite({{ $invite->inviteId }})">{{ __('wk::deals.decline') }}</button>
    </p>
</li>
