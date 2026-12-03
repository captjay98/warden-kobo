@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', __('wk::ops.people.title'))
@section('content')
    <h1>{{ __('wk::ops.people.title') }}</h1>
    @include('wk::ops.partials.notes')
    <section class="wk-ops__card" aria-labelledby="us-h">
        <h2 id="us-h">{{ __('wk::ops.people.accounts') }}</h2>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.people.name') }}</th><th>{{ __('wk::ops.people.kind') }}</th><th>{{ __('wk::ops.people.phone') }}</th><th>{{ __('wk::ops.people.verified') }}</th>@if ($ops->canAdminister)<th>{{ __('wk::ops.people.resolver_access', ['role' => $profile->roleLabel('resolver')]) }}</th>@endif</tr></thead>
            <tbody>
            @foreach ($d['users'] as $u)
                <tr>
                    <td>{{ $u['name'] }}</td><td>{{ $u['kind'] }}</td><td>{{ $u['phone'] }}</td><td>{{ $u['verified'] ? __('wk::ops.yes') : __('wk::ops.no') }}</td>
                    @if ($ops->canAdminister)
                        <td>@if ($u['kind'] === 'member')
                            <form method="post" action="{{ route('warden-kobo.ops.people.permit') }}">@csrf
                                <input type="hidden" name="user_id" value="{{ $u['id'] }}">
                                <button type="submit" class="wk-ops__button">{{ __('wk::ops.people.permit_button', ['role' => $profile->roleLabel('resolver')]) }}</button>
                            </form>
                        @endif</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
    <section class="wk-ops__card" aria-labelledby="gr-h">
        <h2 id="gr-h">{{ __('wk::ops.people.desk') }}</h2>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.people.name') }}</th><th>{{ __('wk::ops.people.desk_col') }}</th><th>{{ __('wk::ops.people.scope') }}</th>@if ($ops->canAdminister)<th></th>@endif</tr></thead>
            <tbody>
            @forelse ($d['grants'] as $g)
                <tr>
                    <td>{{ $g['name'] }}</td><td>{{ $profile->roleLabel($g['role']) }}</td><td>{{ $g['scope'] }}</td>
                    @if ($ops->canAdminister)
                        <td>@if ($g['role'] === 'resolver' && $g['scope'] === '' && $g['user_id'] !== $ops->user->id)
                            <form method="post" action="{{ route('warden-kobo.ops.people.withdraw', $g['id']) }}">@csrf
                                <button type="submit" class="wk-ops__button">{{ __('wk::ops.people.withdraw_button') }}</button>
                            </form>
                        @endif</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="4">{{ __('wk::ops.people.no_desk') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
    <section class="wk-ops__card" aria-labelledby="po-h">
        <h2 id="po-h">{{ __('wk::ops.people.payouts') }}</h2>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.people.name') }}</th><th>{{ __('wk::ops.people.bank') }}</th><th>{{ __('wk::ops.people.last4') }}</th></tr></thead>
            <tbody>
            @forelse ($d['payouts'] as $p)
                <tr><td>{{ $p['name'] }}</td><td>{{ $p['bank'] }}</td><td>{{ $p['last4'] }}</td></tr>
            @empty
                <tr><td colspan="3">{{ __('wk::ops.people.no_payouts') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection
