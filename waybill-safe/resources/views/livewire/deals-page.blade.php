<div class="wb-stack">
    <h1>{{ __('accounts.deals.title') }}</h1>
    @if ($notice !== null)
        <p class="wb-error" role="alert">{{ $notice }}</p>
    @endif
    <div class="wb-tabs" role="group" aria-label="{{ __('accounts.deals.title') }}">
        <button type="button" class="wb-tab" wire:click="show('open')" @if ($tab === 'open') aria-current="true" @endif>{{ __('accounts.deals.open') }} · {{ count($open) }}</button>
        <button type="button" class="wb-tab" wire:click="show('finished')" @if ($tab === 'finished') aria-current="true" @endif>{{ __('accounts.deals.finished') }} · {{ count($done) }}</button>
    </div>
    <x-wk::deal-list :rows="$rows" :now="$now">
        <x-slot:empty>
            <p>{{ __('accounts.deals.empty') }}</p>
            <a class="wb-button" href="{{ route('deals.create') }}">{{ __('accounts.deals.create') }}</a>
        </x-slot:empty>
        @foreach ($rows as $row)
            <x-wk::deal-row :row="$row" :now="$now" :role-label="\App\Support\RoleLabel::for($row->roleKey)"
                :state-label="__('accounts.deals.state.'.$row->state)" :href="$row->ref !== null ? route('deals.track', ['ref' => $row->ref]) : null" namespace="next" wire:key="row-{{ $row->kind }}-{{ $row->ref ?? $row->inviteId }}" />
        @endforeach
    </x-wk::deal-list>
    <a class="wb-button" href="{{ route('deals.create') }}">{{ __('accounts.deals.create') }}</a>
</div>
