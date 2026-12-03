<section class="wk-ops__card" aria-labelledby="cl-h">
    <h2 id="cl-h">{{ __('ops.carriers.title') }}</h2>
    <p class="wk-ops__hint">{{ __('ops.carriers.hint', ['carrier' => mb_strtolower($carrier), 'seller' => mb_strtolower($seller)]) }}</p>
    <table class="wk-ops__table">
        <thead><tr><th>{{ $seller }}</th><th>{{ $carrier }}</th><th>{{ __('ops.carriers.default') }}</th><th>{{ __('ops.carriers.accepted') }}</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr><td>{{ $r['seller'] }}</td><td>{{ $r['carrier'] }}</td><td>{{ $r['is_default'] ? __('ops.carriers.yes') : __('ops.carriers.no') }}</td><td>{{ $r['accepted_at'] }}</td></tr>
        @empty
            <tr><td colspan="4">{{ __('ops.carriers.none', ['carrier' => mb_strtolower($carrier)]) }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
