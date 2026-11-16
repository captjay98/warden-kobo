@extends('layouts.app')
@section('content')
    <section class="ir-card">
        <h1>Buy feed with an AI that cannot pay</h1>
        <p>Tell the buying agent what you need. It drafts an order from the {{ config('inputrun.catalog_label') }}. Only you approve it, and only Warden pays.</p>
        <a class="ir-button" href="{{ route('warden-kobo.judge.signup') }}">Judge access</a>
    </section>
@endsection
