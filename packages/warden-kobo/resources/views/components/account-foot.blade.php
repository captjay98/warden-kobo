@props(['judges' => true, 'member' => false, 'prompt' => null, 'link' => null, 'href' => null])
{{-- The foot of every account card: one centred line "prompt + link" (only the link is a link), then under a thin divider one quiet line
     that routes between members and judges. The simulated-SMS note lives in the phone hint, not here. The slot is for a button (resend). --}}
<div class="wk-account__foot">
    @if ($prompt !== null)<p class="wk-account__switch">{{ $prompt }} <a class="wk-tap" href="{{ $href }}">{{ $link }}</a></p>@endif
    {{ $slot }}
    @if ($judges || $member)
        <p class="wk-account__quiet">
            @if ($judges){{ __('wk::accounts.judges.prompt') }} <a class="wk-tap" href="{{ route('warden-kobo.judge.signup') }}">{{ __('wk::accounts.judges.link') }}</a>@else{{ __('wk::accounts.not_judge.prompt') }} <a class="wk-tap" href="{{ route('warden-kobo.member.signup') }}">{{ __('wk::accounts.not_judge.link') }}</a>@endif
        </p>
    @endif
</div>
