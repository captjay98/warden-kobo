<?php

declare(strict_types=1);

namespace WardenKobo\Auth;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * The package's view of a `users` row (judge or owner). It carries Sanctum tokens for the MCP door (design 19.6).
 * Apps may point `auth.providers.users.model` at it, or give their own User model the HasApiTokens trait.
 *
 * @property int $id
 * @property string $name
 * @property string $kind
 * @property int|null $workspace_id
 */
class WkUser extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'users';

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];
}
