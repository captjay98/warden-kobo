@foreach ($missing as $table)
    <p class="wk-ops__note">{{ __('ops.suppliers.missing', ['table' => $table]) }}</p>
@endforeach
<p class="wk-ops__hint">{{ __('ops.suppliers.catalog_note') }}</p>
<section class="wk-ops__card" aria-labelledby="su-h">
    <h2 id="su-h">{{ __('ops.suppliers.suppliers') }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.suppliers.name') }}</th><th>{{ __('ops.suppliers.city') }}</th><th>{{ __('ops.suppliers.allowlisted') }}</th><th>{{ __('ops.suppliers.items') }}</th></tr></thead>
        <tbody>
        @forelse ($suppliers as $s)
            <tr><td>{{ $s['name'] }}</td><td>{{ $s['city'] }}</td><td>{{ $s['allowlisted'] ? __('ops.suppliers.yes') : __('ops.suppliers.no') }}</td><td>{{ $s['items'] }}</td></tr>
        @empty
            <tr><td colspan="4">{{ __('ops.suppliers.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<section class="wk-ops__card" aria-labelledby="ci-h">
    <h2 id="ci-h">{{ __('ops.suppliers.catalog') }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.suppliers.name') }}</th><th>{{ __('ops.suppliers.supplier') }}</th><th>{{ __('ops.suppliers.category') }}</th><th>{{ __('ops.suppliers.unit') }}</th><th>{{ __('ops.suppliers.price') }}</th></tr></thead>
        <tbody>
        @forelse ($items as $i)
            <tr><td>{{ $i['name'] }}</td><td>{{ $i['supplier'] }}</td><td>{{ $i['category'] }}</td><td>{{ $i['unit'] }}</td><td class="wk-ops__amount">{{ $i['price'] }}</td></tr>
        @empty
            <tr><td colspan="5">{{ __('ops.suppliers.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<section class="wk-ops__card" aria-labelledby="or-h">
    <h2 id="or-h">{{ __('ops.suppliers.requests') }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.suppliers.ref') }}</th><th>{{ __('ops.suppliers.request') }}</th><th>{{ __('ops.suppliers.cap') }}</th><th>{{ __('ops.suppliers.at') }}</th></tr></thead>
        <tbody>
        @forelse ($requests as $r)
            <tr><td>{{ $r['ref'] }}</td><td>{{ $r['text'] }}</td><td class="wk-ops__amount">{{ $r['cap'] }}</td><td>{{ $r['at'] }}</td></tr>
        @empty
            <tr><td colspan="4">{{ __('ops.suppliers.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
