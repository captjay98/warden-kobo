@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', $profile->entityPlural)
@section('content')
    <h1>{{ $profile->entityPlural }}</h1>
    <form method="get" action="{{ route('warden-kobo.ops.escrows') }}" class="wk-ops__filters">
        <label>Reference <input type="search" name="q" value="{{ $q }}" maxlength="12"></label>
        <label>State
            <select name="state">
                <option value="">Any</option>
                @foreach ($states as $s)
                    <option value="{{ $s->value }}" @selected($state === $s->value)>{{ $s->value }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="wk-ops__button">Search</button>
    </form>
    @if ($rows === [])
        <p class="wk-ops__hint">No {{ strtolower($profile->entityPlural) }} match.</p>
    @else
        <table class="wk-ops__table">
            <thead><tr><th>Reference</th><th>State</th><th>Held</th><th>Deadline</th><th>Created</th></tr></thead>
            <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td><a href="{{ route('warden-kobo.ops.escrow', $row['ref']) }}">{{ $row['ref'] }}</a></td>
                    <td>{{ $row['state'] }}</td>
                    <td>{{ $row['held'] }}</td>
                    <td>{{ $row['deadline_at'] }}</td>
                    <td>{{ $row['created_at'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
@endsection
