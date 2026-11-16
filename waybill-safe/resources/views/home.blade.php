@extends('layouts.app')
@section('content')
    <section class="wb-card">
        <h1>Pay for WhatsApp goods safely</h1>
        <p>The buyer's money is held until the parcel arrives and the buyer gives a code.</p>
        <a class="wb-button" href="{{ route('warden-kobo.judge.signup') }}">Judge access</a>
    </section>
@endsection
