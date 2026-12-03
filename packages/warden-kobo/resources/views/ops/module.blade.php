@extends(config('warden-kobo.ops.layout', 'wk::ops.layout'))
@section('title', $title)
@section('content')
    <h1>{{ $title }}</h1>
    {!! $body !!}
@endsection
