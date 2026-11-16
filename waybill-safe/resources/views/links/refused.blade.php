@extends('layouts.app')
@section('content')
    <section class="wb-card wb-stack" aria-labelledby="link-refused">
        <h1 id="link-refused">{{ __('accounts.link.title') }}</h1>
        <p role="alert">{{ $message }}</p>
        <p class="wb-muted">{{ __('accounts.link.help') }}</p>
        <a class="wb-button" href="{{ url('/deals') }}">{{ __('accounts.nav.my_deals') }}</a>
    </section>
@endsection
