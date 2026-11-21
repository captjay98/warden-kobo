<div class="wb-stack">
    <h1>{{ __('accounts.deals.title') }}</h1>
    @if ($notice !== null)
        <p class="wb-error" role="alert">{{ $notice }}</p>
    @endif
    <div class="wb-tabs" role="group" aria-label="{{ __('accounts.deals.title') }}">
        <button type="button" class="wb-tab" wire:click="show('open')" @if ($tab === 'open') aria-current="true" @endif>{{ __('accounts.deals.open') }} · {{ count($open) }}</button>
        <button type="button" class="wb-tab" wire:click="show('finished')" @if ($tab === 'finished') aria-current="true" @endif>{{ __('accounts.deals.finished') }} · {{ count($done) }}</button>
    </div>
    @if (count($rows) > 0)
        <div class="wb-table-head wb-table-head--deals" aria-hidden="true">
            <span>{{ __('accounts.cols.deal') }}</span><span>{{ __('accounts.cols.role') }}</span><span>{{ __('accounts.cols.state') }}</span><span>{{ __('accounts.cols.amount') }}</span><span>{{ __('accounts.cols.next') }}</span>
        </div>
    @endif
    <x-wk::deal-list :rows="$rows" :now="$now" class="wb-deal-table">
        <x-slot:empty>
            <p>{{ __('accounts.deals.empty') }}</p>
            <a class="wb-button" href="{{ route('deals.create') }}">{{ __('accounts.deals.create') }}</a>
        </x-slot:empty>
        @foreach ($rows as $row)
            <x-wk::deal-row :row="$row" :now="$now" :role-label="\App\Support\RoleLabel::for($row->roleKey)"
                :state-label="__('accounts.deals.state.'.$row->state)" :href="$row->ref !== null ? route('deals.track', ['ref' => $row->ref]) : null" wire:key="row-{{ $row->kind }}-{{ $row->ref ?? $row->inviteId }}" />
        @endforeach
    </x-wk::deal-list>
    @if ($tab === 'open' && count($drafts) > 0)
        <section class="wb-stack" aria-labelledby="wb-drafts">
            <h2 id="wb-drafts">{{ __('accounts.deals.drafts') }} · {{ count($drafts) }}</h2>
            <p class="wb-muted">{{ __('accounts.deals.drafts_help') }}</p>
            <div class="wb-table-head wb-table-head--deals" aria-hidden="true">
                <span>{{ __('accounts.cols.deal') }}</span><span>{{ __('accounts.cols.role') }}</span><span>{{ __('accounts.cols.state') }}</span><span>{{ __('accounts.cols.amount') }}</span><span>{{ __('accounts.cols.next') }}</span>
            </div>
            <x-wk::deal-list :rows="$drafts" :now="$now" class="wb-deal-table">
                @foreach ($drafts as $row)
                    <x-wk::deal-row :row="$row" :now="$now" :role-label="\App\Support\RoleLabel::for($row->roleKey)"
                        :state-label="__('accounts.deals.state.'.$row->state)" :href="route('deals.track', ['ref' => $row->ref])" wire:key="draft-{{ $row->ref }}" />
                @endforeach
            </x-wk::deal-list>
        </section>
    @endif
    <a class="wb-button" href="{{ route('deals.create') }}">{{ __('accounts.deals.create') }}</a>
</div>
