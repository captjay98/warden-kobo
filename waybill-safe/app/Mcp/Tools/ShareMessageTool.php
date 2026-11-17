<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Deals\ShareMessage;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\DraftLookup;

/** `share_message`: the WhatsApp text for a deal link. The same builder as the vendor's share screen. */
final class ShareMessageTool extends ReadTool
{
    protected string $name = 'share_message';

    protected string $description = 'The WhatsApp message to send the buyer for a drafted deal, with the link and the three steps.';

    public function fields(): array
    {
        return ['deal_ref' => Field::ref('The deal reference from draft_deal_link.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $draft = DraftLookup::byRef($context->workspaceId, (string) $input['deal_ref'], $context->member());
        if ($draft === null) {
            return ToolResult::error('Not found.');
        }
        $link = url('/d/'.$draft->token);

        return ToolResult::ok(['text' => ShareMessage::text($link), 'steps' => ShareMessage::steps(), 'whatsapp_url' => ShareMessage::whatsappUrl($link)]);
    }
}
