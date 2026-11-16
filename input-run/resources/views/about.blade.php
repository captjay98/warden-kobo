@extends('layouts.app')
@section('title', 'About this demo')
@section('content')
    <section class="ir-ticket ir-stack" aria-labelledby="about-title">
        <h1 id="about-title">About this demo</h1>
        <p>This is a sandbox. No real money moves and nothing here is a bank or a deposit holder.</p>
        <x-wk::honesty-notes>
            <li>{{ config('inputrun.catalog_label') }}: prices and suppliers are made up for this demo.</li>
        </x-wk::honesty-notes>
    </section>
@endsection
