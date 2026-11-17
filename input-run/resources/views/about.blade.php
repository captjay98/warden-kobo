@extends('layouts.app')
@section('title', 'About this demo')
@section('content')
    <div class="ir-page">
        <section class="ir-ticket ir-stack ir-page__main ir-primary" aria-labelledby="about-title">
            <h1 id="about-title">About this demo</h1>
            <p>This is a sandbox. No real money moves and nothing here is a bank or a deposit holder.</p>
            <x-wk::honesty-notes>
                <li>{{ config('inputrun.catalog_label') }}: prices and suppliers are made up for this demo.</li>
            </x-wk::honesty-notes>
        </section>
        <aside class="ir-page__side" aria-label="{{ __('landing.package.title') }}">
            <div class="ir-card">
                <h2>{{ __('landing.package.title') }}</h2>
                <p class="ir-muted">{{ __('landing.package.body') }}</p>
            </div>
        </aside>
    </div>
@endsection
