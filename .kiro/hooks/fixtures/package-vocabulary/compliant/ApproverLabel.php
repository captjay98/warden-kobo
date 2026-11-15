<?php
// @target packages/warden-kobo/src/Escrow/RoleLabel.php
namespace WardenKobo\Escrow;

use Vendor\Package\Thing; // vendor\ is Composer's, not an app word

final class RoleLabel
{
    public function approver(): string
    {
        // The approver approves the exact payload.
        return config('roles.approver');
    }
}
