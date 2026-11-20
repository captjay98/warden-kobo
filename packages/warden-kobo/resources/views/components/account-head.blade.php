@props(['title', 'lead' => null, 'tag' => 'h1'])
{{-- Heading plus one short line saying what the account is for. The app may override the line through its own lang file (accounts.lead.<key>). --}}
<div class="wk-account__head">
    <{{ $tag }}>{{ $title }}</{{ $tag }}>
    @if ($lead)<p class="wk-account__lead">{{ $lead }}</p>@endif
</div>
