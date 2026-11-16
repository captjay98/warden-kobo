<?php

declare(strict_types=1);

namespace WardenKobo\Models;

use Illuminate\Database\Eloquent\Model;
use WardenKobo\Workspace\BelongsToWorkspace;

/** Read model over warden_drafts. Writes go through Warden. */
final class DraftRecord extends Model
{
    use BelongsToWorkspace;

    public $timestamps = false;

    protected $table = 'warden_drafts';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::addGlobalScope(new \WardenKobo\Parties\PartyScope());
    }
}
