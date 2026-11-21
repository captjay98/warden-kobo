@extends('layouts.app')
@section('title', __('about.title'))
@section('content')
    @php
        $p = [
            'farmer' => \App\Support\RoleLabel::inSentence('approver'),
            'mill' => \App\Support\RoleLabel::inSentence('seller'),
            'driver' => \App\Support\RoleLabel::inSentence('carrier'),
            'agent' => \App\Support\RoleLabel::inSentence('proposer'),
            'catalog' => config('inputrun.catalog_label'),
        ];
        $p['arbiter'] = \App\Support\RoleLabel::inSentence('resolver');
        $sub = [':dispatch' => \WardenKobo\Escrow\WindowWords::duration(\WardenKobo\Escrow\DealWindows::defaults()->hours('dispatch')), ':arbiter' => $p['arbiter'], ':catalog' => $p['catalog'], ':mill' => $p['mill'], ':driver' => $p['driver'], ':farmer' => $p['farmer'], ':agent' => $p['agent']];
    @endphp
    <div class="ir-page">
        <section class="ir-ticket ir-stack ir-page__main ir-primary ir-about" aria-labelledby="about-title">
            <h1 id="about-title">{{ __('about.title') }}</h1>
            <x-wk::honesty-notes>
                <li>{{ config('inputrun.catalog_label') }}: prices and suppliers are made up for this demo.</li>
                <li>{{ __('about.sms') }}</li>
                <li>{{ __('about.rule_motto') }}</li>
            </x-wk::honesty-notes>


            <h2>{{ __('about.who.title') }}</h2>
            <p>{{ strtr(__('about.who.body'), $sub) }}</p>

            <h2 id="flow">{{ __('about.flow.title') }}</h2>
            <ol class="ir-line">
                @foreach (__('about.flow.steps') as $step)
                    <li><h3>{{ $step['title'] }}</h3><p>{{ strtr($step['body'], $sub) }}</p></li>
                @endforeach
            </ol>

            <h2 id="money">{{ __('about.money.title') }}</h2>
            <p><span class="ir-fee">{{ __('about.money.fee_label') }} <b class="wk-mono">{{ __('about.money.fee') }}</b></span></p>
            <div class="ir-ledger3">
                @foreach (['pay', 'release', 'reject'] as $block)
                    <div>
                        <h3>{{ __('about.money.'.$block.'_title') }}</h3>
                        @foreach (__('about.money.'.$block) as [$label, $amount])
                            <p class="ir-money @if ($block === 'pay' && $loop->last) ir-money--total @endif"><span>{{ $label }}</span><span class="wk-mono">{{ $amount }}</span></p>
                        @endforeach
                    </div>
                @endforeach
            </div>
            <p class="ir-muted">{{ __('about.money.note') }}</p>

            <h2 id="faq">{{ __('about.faq.title') }}</h2>
            <div class="ir-faq">
                @foreach (__('about.faq.items') as $item)
                    <details><summary>{{ $item['q'] }}</summary><p>{{ $item['a'] }}</p></details>
                @endforeach
            </div>
        </section>
    </div>
@endsection
