@foreach ($missing as $table)
    <p class="wk-ops__note">{{ __('ops.listings.missing', ['table' => $table]) }}</p>
@endforeach
<section class="wk-ops__card" aria-labelledby="li-h">
    <h2 id="li-h">{{ __('ops.listings.listings') }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.listings.col_listings_title') }}</th><th>{{ __('ops.listings.col_listings_place') }}</th><th>{{ __('ops.listings.col_listings_source') }}</th><th>{{ __('ops.listings.col_listings_status') }}</th><th>{{ __('ops.listings.col_listings_rent') }}</th></tr></thead>
        <tbody>
        @forelse ($listings as $r)
            <tr><td>{{ $r['title'] }}</td><td>{{ $r['place'] }}</td><td>{{ $r['source'] }}</td><td>{{ $r['status'] }}</td><td class="wk-ops__amount">{{ $r['rent'] }}</td></tr>
        @empty
            <tr><td colspan="5">{{ __('ops.listings.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<section class="wk-ops__card" aria-labelledby="pv-h">
    <h2 id="pv-h">{{ __('ops.listings.proofs') }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.listings.col_proofs_type') }}</th><th>{{ __('ops.listings.col_proofs_disco') }}</th><th>{{ __('ops.listings.col_proofs_status') }}</th><th>{{ __('ops.listings.col_proofs_at') }}</th></tr></thead>
        <tbody>
        @forelse ($proofs as $r)
            <tr><td>{{ $r['type'] }}</td><td>{{ $r['disco'] }}</td><td>{{ $r['status'] }}</td><td>{{ $r['at'] }}</td></tr>
        @empty
            <tr><td colspan="4">{{ __('ops.listings.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<section class="wk-ops__card" aria-labelledby="kc-h">
    <h2 id="kc-h">{{ __('ops.listings.kyc', ['seller' => $seller]) }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.listings.col_kyc_bank') }}</th><th>{{ __('ops.listings.col_kyc_account') }}</th><th>{{ __('ops.listings.col_kyc_name') }}</th><th>{{ __('ops.listings.col_kyc_provider') }}</th><th>{{ __('ops.listings.col_kyc_status') }}</th></tr></thead>
        <tbody>
        @forelse ($kyc as $r)
            <tr><td>{{ $r['bank'] }}</td><td class="wk-ops__amount">{{ $r['account'] }}</td><td>{{ $r['name'] }}</td><td>{{ $r['provider'] }}</td><td>{{ $r['status'] }}</td></tr>
        @empty
            <tr><td colspan="5">{{ __('ops.listings.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<section class="wk-ops__card" aria-labelledby="rc-h">
    <h2 id="rc-h">{{ __('ops.listings.receipts') }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.listings.col_receipts_event') }}</th><th>{{ __('ops.listings.col_receipts_amount') }}</th><th>{{ __('ops.listings.col_receipts_outcome') }}</th><th>{{ __('ops.listings.col_receipts_at') }}</th></tr></thead>
        <tbody>
        @forelse ($receipts as $r)
            <tr><td>{{ $r['event'] }}</td><td class="wk-ops__amount">{{ $r['amount'] }}</td><td>{{ $r['outcome'] }}</td><td>{{ $r['at'] }}</td></tr>
        @empty
            <tr><td colspan="4">{{ __('ops.listings.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
<section class="wk-ops__card" aria-labelledby="rf-h">
    <h2 id="rf-h">{{ __('ops.listings.refunds') }}</h2>
    <table class="wk-ops__table">
        <thead><tr><th>{{ __('ops.listings.col_refunds_amount') }}</th><th>{{ __('ops.listings.col_refunds_reason') }}</th><th>{{ __('ops.listings.col_refunds_status') }}</th><th>{{ __('ops.listings.col_refunds_at') }}</th></tr></thead>
        <tbody>
        @forelse ($refunds as $r)
            <tr><td class="wk-ops__amount">{{ $r['amount'] }}</td><td>{{ $r['reason'] }}</td><td>{{ $r['status'] }}</td><td>{{ $r['at'] }}</td></tr>
        @empty
            <tr><td colspan="4">{{ __('ops.listings.none') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
