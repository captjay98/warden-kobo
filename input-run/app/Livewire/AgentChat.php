<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Agent\AgentRunner;
use App\Agent\AgentUnavailableException;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;
use WardenKobo\Workspace\Engine;

/** F1 and F6: the farmer's chat with the buying agent. With no key, or past a ceiling, it says so and shows nothing made up (R15.6). */
#[Layout('layouts.app')]
#[Title('Buy feed')]
final class AgentChat extends Component
{
    public string $request = '';

    public ?string $notice = null;

    public function send(AgentRunner $runner, Engine $engine): void
    {
        $this->notice = null;
        $text = trim($this->request);
        if ($text === '') {
            return;
        }
        try {
            $runner->run($engine->workspaceId(), auth()->id(), mb_substr($text, 0, 500));
            $this->request = '';
        } catch (AgentUnavailableException $e) {
            $this->notice = $e->getMessage();
        } catch (Throwable) {
            $this->notice = 'The agent could not answer just now. Nothing was ordered. Please try again.';
        }
    }

    public function render(AgentRunner $runner, Engine $engine): View
    {
        $ws = $engine->workspaceId();
        $messages = DB::table('agent_messages')->where('workspace_id', $ws)
            ->when(auth()->user()?->kind === 'member', fn ($q) => $q->where('user_id', auth()->id()), fn ($q) => $q->whereNull('user_id'))->orderBy('id')->limit(40)->get()->map(fn ($m): array => [
            'role' => (string) $m->role, 'body' => (string) $m->body,
            'steps' => $m->steps === null ? [] : array_column(json_decode((string) $m->steps, true) ?? [], 'tool'),
            'link' => $m->draft_ref === null ? null : $this->linkFor((string) $m->draft_ref),
        ])->all();

        $latestRef = DB::table('agent_messages')->where('workspace_id', $ws)
            ->when(auth()->user()?->kind === 'member', fn ($q) => $q->where('user_id', auth()->id()), fn ($q) => $q->whereNull('user_id'))
            ->whereNotNull('draft_ref')->orderByDesc('id')->value('draft_ref');

        return view('livewire.agent-chat', [
            'latest' => $latestRef === null ? null : $this->summaryFor((string) $latestRef),
            'messages' => $messages,
            'off' => ! $runner->available() ? 'No AI model is available on this server, so the agent is off.' : null,
        ]);
    }

    /** The newest drafted order, as words for the card beside the conversation. Money is formatted for display only. */
    private function summaryFor(string $ref): ?array
    {
        $draft = app(Engine::class)->warden()->draftByRef($ref);
        if ($draft === null) {
            return null;
        }
        $p = $draft->payload;
        $naira = fn (int $kobo): string => \WardenKobo\Money\NairaFormatter::forRole($kobo);

        return [
            'ref' => $ref,
            'mill' => (string) ($p['extras']['mill'] ?? ''),
            'lines' => array_map(fn (array $l): string => $l['qty'].' × '.$l['name'], $p['extras']['lines'] ?? []),
            'item' => $naira((int) $p['item']['amount_minor']),
            'delivery' => $naira((int) $p['carrier_fee_minor']),
            'total' => $naira((int) $p['total_minor']),
            'link' => url('/o/'.$draft->token),
        ];
    }

    private function linkFor(string $ref): ?string
    {
        $draft = app(Engine::class)->warden()->draftByRef($ref);

        return $draft === null ? null : url('/o/'.$draft->token);
    }
}
