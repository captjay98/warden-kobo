<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Deals\DealDrafting;
use App\Mcp\Tools\Concerns\DealTerms;
use InvalidArgumentException;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\DraftLimitException;

/** `draft_deal_link`: drafts a deal and returns the buyer's link. It cannot approve; the buyer does that. */
final class DraftDealLink extends DraftTool
{
    use DealTerms;

    protected string $name = 'draft_deal_link';

    protected string $description = 'Draft a deal and get the link to send the buyer. Only the buyer can approve it.';

    public function fields(): array
    {
        $ids = array_keys((array) config('parks.list'));

        return $this->termFields() + [
            'origin_park' => Field::enum('The park where the driver collects the parcel.', $ids),
            'destination_park' => Field::enum('The park where the buyer collects the parcel.', $ids),
        ];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $drafting = app(DealDrafting::class);
        $terms = $this->dealInput($input) + ['origin' => (string) $input['origin_park'], 'destination' => (string) $input['destination_park']];
        try {
            $gateway = $context->gateway() ?? throw new \LogicException('draft tool without a gateway');
            $member = $context->member();
            if ($member === null) {
                $quote = $drafting->quote($terms);
                $draft = $drafting->draftVia($gateway, $terms, $context->origin);
            } else {
                // The member's own checks (driver, payout account, limits) speak first, in plain words; the quote follows the draft.
                $draft = $drafting->draftViaForMember($gateway, $terms, $context->origin, $member);
                $quote = $drafting->quote($terms, $member);
            }
        } catch (InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage());
        } catch (DraftLimitException) {
            return ToolResult::error('This workspace already has the most open drafts allowed. Cancel one or let it expire first.');
        }

        return ToolResult::ok([
            'deal_ref' => (string) $draft->ref,
            'link' => url('/d/'.$draft->token),
            'fingerprint' => Canonical::shortHash($draft->payloadHash),
        ] + $this->money($quote));
    }
}
