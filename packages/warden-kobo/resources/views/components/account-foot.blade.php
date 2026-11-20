@props(['sim' => false, 'judges' => true, 'member' => false])
{{-- The foot of every account card: the simulated-SMS note where it applies, the switch link (slot), and the route between judges and members. --}}
<div class="wk-account__foot">
    @if ($sim)<p class="wk-note">{{ __('wk::accounts.simulated') }}</p>@endif
    {{ $slot }}
    @if ($judges)<p><a class="wk-tap" href="{{ route('warden-kobo.judge.signup') }}">{{ __('wk::accounts.judges') }}</a></p>@endif
    @if ($member)<p><a class="wk-tap" href="{{ route('warden-kobo.member.signup') }}">{{ __('wk::accounts.not_judge') }}</a></p>@endif
</div>
