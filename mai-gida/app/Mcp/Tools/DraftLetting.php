<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\StateRulePack;
use App\Services\Lettings\LettingLookup;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Lettings\LettingService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Warden\Canonical;

/** `draft_letting`: drafts an open deed for the member's own listing. It cannot add a tenant or approve; the tenant does that in the app. */
final class DraftLetting extends DraftTool
{
    protected string $name = 'draft_letting';

    protected string $description = 'Draft an open rent deed for your own listing and get its fingerprint and preview link. Fees over the state cap are refused.';

    public function fields(): array
    {
        $packs = StateRulePack::query()->orderBy('state')->pluck('state')->all();

        return [
            'listing_id' => Field::integer('The id of your own listing.', 1, 2_000_000_000),
            'jurisdiction' => Field::enum('The state rule pack; it must match the listing.', $packs === [] ? ['KD', 'FC', 'LA', 'NG_DEFAULT'] : array_values(array_map('strval', $packs))),
            'rent_naira' => Field::naira('The yearly rent in naira, as text, for example "1200000".'),
            'agency_fee_naira' => Field::naira('The agency fee in naira, as text.'),
            'legal_fee_naira' => Field::naira('The legal fee in naira, as text.'),
        ];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $member = $context->member();
        // A judge's token has no member: the judge holds every role in their own sandbox and drafts for its own workspace.
        if ($member === null && $context->userId === null) {
            return ToolResult::error('Sign in to draft a deed.');
        }

        try {
            $listing = $member !== null
                ? app(LettingLookup::class)->draftableListing($member, (int) $input['listing_id'])
                : app(LettingLookup::class)->sandboxListing($context->workspaceId, (int) $input['listing_id']);
            if ((string) $listing->state !== (string) $input['jurisdiction']) {
                return ToolResult::error('That listing is in a different state. Use its own state rule pack.');
            }
            $gateway = $context->gateway() ?? throw new \LogicException('draft tool without a gateway');
            $draft = app(LettingService::class)->draftOpen(
                $gateway, $context->origin, $member, $listing, (int) $input['rent_naira'], (int) $input['agency_fee_naira'], (int) $input['legal_fee_naira'],
                $member === null ? $context->userId : null,
            );
        } catch (ModelNotFoundException) {
            return ToolResult::error('Not found.');
        } catch (LettingRefusedException $e) {
            $words = array_map(fn (array $v): string => $v['message'], $e->violations);

            return ToolResult::error($words === [] ? 'This deed cannot be drafted.' : 'Over the cap: '.implode(' ', $words));
        }

        // A stateless preview handle; the draft's own token is never returned.
        $handle = substr(hash_hmac('sha256', 'draft:'.$draft->id, (string) config('app.key')), 0, 24);

        return ToolResult::ok([
            'letting_ref' => (string) $draft->ref,
            'fingerprint' => Canonical::shortHash($draft->payloadHash),
            'link' => url('/l/'.$handle),
            'note' => 'Open deed. The tenant is added and approves in the app.',
        ]);
    }
}
