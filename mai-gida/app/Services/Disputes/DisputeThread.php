<?php

declare(strict_types=1);

namespace App\Services\Disputes;

use App\Models\Letting;
use App\Models\Listing;
use App\Models\MediaUpload;
use App\Policies\LettingPolicy;
use App\Services\Lettings\LettingLookup;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Media\MediaStore;
use App\Services\Media\MediaUrls;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Inbox\Notifier;
use WardenKobo\Mcp\Audit\Redactor;
use WardenKobo\Parties\Grants;

/**
 * The words and files the people on a disputed letting exchange (parties and the granted resolver). A message is text and
 * file keys. It never changes the deal, moves money or settles anything: a person decides in `resolve`. The thread never holds
 * or returns a Release or Reject Code, a token or a storage key; the inbox notice for a post carries no body text.
 */
final class DisputeThread
{
    public const NOTICE = 'Never share a release or reject code in this thread. MaiGida will never ask for one.';

    public function __construct(
        private readonly LettingLookup $lookup,
        private readonly LettingPolicy $policy,
        private readonly MediaStore $media,
        private readonly MediaUrls $urls,
    ) {}

    /**
     * Oldest first. Attachment urls are signed for the reader and expire in minutes.
     *
     * @return array{messages: list<array<string, mixed>>, page: array<string, mixed>}
     */
    public function messages(WkUser $viewer, Letting $letting, int $page, int $perPage, bool $audit = true): array
    {
        $query = DB::table('disputes_messages')->where('letting_id', $letting->id);
        $total = (clone $query)->count();
        $rows = $query->orderBy('id')->forPage($page, $perPage)->get();
        $files = DB::table('message_attachments')->whereIn('message_id', $rows->pluck('id'))->orderBy('id')->get()->groupBy('message_id');
        $uploads = MediaUpload::query()->whereIn('id', $files->flatten(1)->pluck('media_upload_id'))->get()->keyBy('id');
        $names = WkUser::query()->whereIn('id', $rows->pluck('author_user_id'))->pluck('name', 'id');
        $zone = (string) config('escrow.rent_windows.timezone', 'Africa/Lagos');

        $messages = $rows->map(fn (object $m): array => [
            'id' => (int) $m->id,
            'author_name' => $m->author_role === 'resolver' ? 'MaiGida Dispute Resolver' : (string) ($names[(int) $m->author_user_id] ?? ucfirst((string) $m->author_role)),
            'author_role' => (string) $m->author_role,
            'mine' => (int) $m->author_user_id === (int) $viewer->id,
            'body' => (string) $m->body,
            'at' => CarbonImmutable::parse((string) $m->created_at)->setTimezone($zone)->toIso8601String(),
            'attachments' => $files->get($m->id, collect())->map(fn (object $a): array => [
                'id' => (int) $a->id, 'kind' => (string) $a->kind, 'name' => (string) $a->name, 'size_bytes' => (int) $a->size_bytes,
                'url' => $this->urls->for($uploads[(int) $a->media_upload_id], (int) $viewer->id),
            ])->all(),
        ])->all();

        if ($audit) {
            $this->audit($letting, (int) $viewer->id, 'thread_read', null, ['messages' => count($messages), 'page' => $page]);
        }

        return ['messages' => $messages, 'page' => ['page' => $page, 'per_page' => $perPage, 'has_more' => $page * $perPage < $total, 'total' => $total]];
    }

    /**
     * @param  list<string>  $keys  `dispute_attachment` upload keys, each the author's own and unused
     * @return array<string, mixed> the message as `messages()` shows it
     */
    public function post(WkUser $author, Letting $letting, string $body, array $keys): array
    {
        if (! $this->lookup->isDisputed($letting)) {
            throw new LettingRefusedException('not_disputed', [['code' => 'not_disputed', 'message' => 'Messages can be added only while the letting is in dispute.']]);
        }
        $clean = $this->clean($body);
        $keys = array_values(array_unique($keys));
        if ($clean === '' && $keys === []) {
            throw ValidationException::withMessages(['body' => 'Write a message or attach a file.']);
        }

        $id = DB::transaction(function () use ($author, $letting, $clean, $keys): int {
            Letting::query()->whereKey($letting->id)->lockForUpdate()->first(); // one writer at a time keeps the per-letting cap exact
            $cap = (int) config('mai-gida.media.dispute_attachment.max_per_letting');
            $used = DB::table('message_attachments')->join('disputes_messages', 'disputes_messages.id', '=', 'message_attachments.message_id')->where('disputes_messages.letting_id', $letting->id)->count();
            if ($used + count($keys) > $cap) {
                throw ValidationException::withMessages(['attachments' => sprintf('A dispute holds at most %d files. This one has room for %d more.', $cap, max(0, $cap - $used))]);
            }
            $uploads = [];
            foreach ($keys as $i => $key) {
                $uploads[] = $this->media->owned($author, $key, 'dispute_attachment', "attachments.{$i}");
            }

            $now = Clocks::forWorkspace((int) $letting->workspace_id)->now()->toIso8601String();
            $messageId = (int) DB::table('disputes_messages')->insertGetId([
                'workspace_id' => (int) $letting->workspace_id, 'letting_id' => $letting->id, 'author_user_id' => (int) $author->id,
                'author_role' => $this->roleOf($author, $letting), 'body' => $clean, 'created_at' => $now,
            ]);
            foreach ($uploads as $upload) {
                DB::table('message_attachments')->insert([
                    'message_id' => $messageId, 'media_upload_id' => $upload->id, 'media_key' => $upload->key,
                    'kind' => $upload->kind === 'document' ? 'pdf' : $upload->kind, 'name' => (string) $upload->original_name, 'size_bytes' => $upload->size_bytes,
                ]);
                $this->media->markAttached($upload, $author);
            }
            $this->audit($letting, (int) $author->id, 'message_posted', $messageId, ['chars' => mb_strlen($clean), 'attachments' => count($uploads)]);
            $this->notifyOthers($author, $letting);

            return $messageId;
        });

        $mine = collect($this->messages($author, $letting, 1, 1000, false)['messages'])->firstWhere('id', $id);

        return $mine ?? [];
    }

    /** An attachment was opened through its signed link: who it was issued to, never the file's key. */
    public function auditAttachmentRead(MediaUpload $upload, ?int $for): void
    {
        $row = DB::table('message_attachments')->join('disputes_messages', 'disputes_messages.id', '=', 'message_attachments.message_id')
            ->where('message_attachments.media_upload_id', $upload->id)->first(['disputes_messages.letting_id', 'disputes_messages.workspace_id']);
        if ($row !== null) {
            $this->auditRow((int) $row->workspace_id, (int) $row->letting_id, $for, 'attachment_read', (int) $upload->id, ['kind' => $upload->kind]);
        }
    }

    /** The text with no markup, no control characters and no stray whitespace at the ends. Links stay plain text. */
    public function clean(string $body): string
    {
        $text = strip_tags(mb_scrub($body));
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);

        return trim($text);
    }

    private function roleOf(WkUser $user, Letting $letting): string
    {
        return match (true) {
            (int) $user->id === (int) $letting->tenant_user_id => 'tenant',
            (int) $user->id === (int) $letting->landlord_user_id => 'landlord',
            $letting->agent_user_id !== null && (int) $user->id === (int) $letting->agent_user_id => 'agent',
            default => 'resolver',
        };
    }

    /** The other parties and the granted resolver get a notice with the place and no text. */
    private function notifyOthers(WkUser $author, Letting $letting): void
    {
        $parties = array_values(array_filter([(int) $letting->tenant_user_id, (int) $letting->landlord_user_id, $letting->agent_user_id === null ? null : (int) $letting->agent_user_id]));
        // shortcut: one Grants read per workspace member (an app may not read package tables); add a package "holders of role" query if members reach the thousands.
        $grants = app(Grants::class);
        $granted = WkUser::query()->where('workspace_id', $letting->workspace_id)->where('kind', 'member')->pluck('id')->map(fn ($v): int => (int) $v)
            ->filter(fn (int $id): bool => in_array('resolver', array_column($grants->forUser($id), 'role'), true))->values()->all();
        $listing = Listing::query()->find($letting->listing_id);
        $place = (string) ($listing?->neighborhood ?: $listing?->city ?: $letting->ref);
        $notifier = new Notifier;

        foreach (WkUser::query()->whereIn('id', array_unique(array_merge($parties, $granted)))->where('id', '!=', (int) $author->id)->get() as $to) {
            if (! in_array((int) $to->id, $parties, true) && ! $this->policy->isResolver($to, $letting)) {
                continue;
            }
            $notifier->to($to, 'dispute', 'dispute_message', ['place' => $place], (int) $letting->deal_id, 'member');
        }
    }

    /** @param  array<string, scalar|null>  $detail ids and counts only */
    private function audit(Letting $letting, int $userId, string $action, ?int $subject, array $detail): void
    {
        $this->auditRow((int) $letting->workspace_id, (int) $letting->id, $userId, $action, $subject, $detail);
    }

    /** @param  array<string, scalar|null>  $detail */
    private function auditRow(int $workspaceId, int $lettingId, ?int $userId, string $action, ?int $subject, array $detail): void
    {
        DB::table('dispute_thread_audit')->insert([
            'workspace_id' => $workspaceId, 'letting_id' => $lettingId, 'user_id' => $userId, 'action' => $action, 'subject_id' => $subject,
            'detail' => json_encode(Redactor::redact($detail), JSON_THROW_ON_ERROR), 'created_at' => Clocks::forWorkspace($workspaceId)->now()->toIso8601String(),
        ]);
    }
}
