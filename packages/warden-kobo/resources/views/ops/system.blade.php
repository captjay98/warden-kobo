@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', __('wk::ops.system.title'))
@section('content')
    <h1>{{ __('wk::ops.system.title') }}</h1>
    @include('wk::ops.partials.notes')
    @if ($ops->canAdminister)
        <section class="wk-ops__card" aria-labelledby="sw-h">
            <h2 id="sw-h">{{ __('wk::ops.system.sweep') }}</h2>
            <p class="wk-ops__hint">{{ __('wk::ops.system.sweep_hint') }}</p>
            <form method="post" action="{{ route('warden-kobo.ops.system.sweep') }}">@csrf
                <button type="submit" class="wk-ops__button">{{ __('wk::ops.system.sweep_button') }}</button>
            </form>
        </section>
    @endif
    <section class="wk-ops__card" aria-labelledby="wh-h">
        <h2 id="wh-h">{{ __('wk::ops.system.webhooks') }}</h2>
        <p><a class="wk-ops__link" href="{{ route('warden-kobo.ops.system', $unmatched ? [] : ['unmatched' => 1]) }}">{{ $unmatched ? __('wk::ops.system.show_all') : __('wk::ops.system.show_unmatched') }}</a></p>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.system.event') }}</th><th>{{ __('wk::ops.system.type') }}</th><th>{{ __('wk::ops.system.unmatched') }}</th><th>{{ __('wk::ops.system.received') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($events as $e)
                <tr><td>{{ $e['event_id'] }}</td><td>{{ $e['type'] }}</td><td>{{ $e['unmatched'] ? __('wk::ops.yes') : __('wk::ops.no') }}</td><td>{{ $e['received_at'] }}</td>
                    <td><a class="wk-ops__link" href="{{ route('warden-kobo.ops.system', ['event' => $e['id']] + ($unmatched ? ['unmatched' => 1] : [])) }}">{{ __('wk::ops.system.view_payload') }}</a></td></tr>
            @empty
                <tr><td colspan="5">{{ __('wk::ops.system.no_events') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        @if ($payload)
            <h3>{{ __('wk::ops.system.payload_of', ['event' => $payload['event_id']]) }}</h3>
            <p class="wk-ops__hint">{{ __('wk::ops.digits_note') }}</p>
            <pre>{{ $payload['payload'] }}</pre>
        @endif
    </section>
    <section class="wk-ops__card" aria-labelledby="sms-h">
        <h2 id="sms-h">{{ __('wk::ops.system.messages') }}</h2>
        <table class="wk-ops__table">
            <thead><tr><th>{{ __('wk::ops.system.queued') }}</th><th>{{ __('wk::ops.system.delivered') }}</th><th>{{ __('wk::ops.system.to') }}</th><th>{{ __('wk::ops.people.kind') }}</th><th>{{ __('wk::ops.system.body') }}</th></tr></thead>
            <tbody>
            @forelse ($sms as $m)
                <tr><td>{{ $m['queued_at'] }}</td><td>{{ $m['delivered_at'] }}</td><td>{{ $profile->roleLabel((string) $m['to_role']) }}</td><td>{{ $m['kind'] }}</td><td>{{ $m['body'] }}</td></tr>
            @empty
                <tr><td colspan="5">{{ __('wk::ops.system.no_messages') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection
