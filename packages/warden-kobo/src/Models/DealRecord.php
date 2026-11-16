<?php

declare(strict_types=1);

namespace WardenKobo\Models;

use Illuminate\Database\Eloquent\Model;
use WardenKobo\Workspace\BelongsToWorkspace;

/** Read model over escrow_deals. State changes go through Escrow. */
final class DealRecord extends Model
{
    use BelongsToWorkspace;

    protected $table = 'escrow_deals';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::addGlobalScope(new \WardenKobo\Parties\PartyScope());
    }
}
