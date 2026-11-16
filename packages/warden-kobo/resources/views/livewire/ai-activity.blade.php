{{-- AI activity (design 19.13). Structure only. Polls every 2 seconds; every value is escaped. --}}
<div class="wk-activity" wire:poll.2s="refresh">
    <h2>AI activity <span class="wk-activity__badge" aria-live="polite">{{ $recent }} {{ $recent === 1 ? 'call' : 'calls' }} in the last minute</span></h2>
    @if ($calls === [])
        <p>No AI calls yet. Connect your AI and ask it to draft something.</p>
    @else
        <ol class="wk-activity__list">
            @foreach ($calls as $c)
                <li class="wk-activity__row wk-activity__row--{{ $c['outcome'] }}">
                    <span class="wk-mono">{{ $c['time'] }}</span>
                    <span class="wk-activity__client">{{ $c['client'] }}</span>
                    <span class="wk-mono wk-activity__tool">{{ $c['tool'] }}</span>
                    <x-wk::status-chip :kind="$c['outcome'] === 'ok' ? 'done' : 'blocked'" :label="match ($c['outcome']) { 'ok' => 'Done', 'refused' => 'Refused', default => 'Error' }" />
                    @if ($c['args'] !== '')<span class="wk-mono wk-activity__args">{{ $c['args'] }}</span>@endif
                    <span class="wk-activity__plain">{{ $c['plain'] }}</span>
                </li>
            @endforeach
        </ol>
    @endif
</div>
