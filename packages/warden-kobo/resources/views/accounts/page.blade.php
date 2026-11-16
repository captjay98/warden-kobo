@extends(config('warden-kobo.accounts.layout', 'wk::judge.layout'))
@section('title', __('wk::accounts.'.match ($component) { 'wk-sign-up' => 'sign_up', 'wk-sign-in' => 'sign_in', 'wk-verify-phone' => 'verify', default => 'profile' }.'.title'))
@section('content')
    @livewire($component)
@endsection
