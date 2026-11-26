<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use WardenKobo\Auth\WkUser;

/**
 * A member's own account view over /api/v1 (MG-R10.1). Never the password, never a token,
 * never the OTP — those exist exactly once, in the response that issues them.
 *
 * @mixin WkUser
 */
final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'phone' => (string) $this->phone,
            'phone_verified' => $this->phone_verified_at !== null,
            'kind' => (string) $this->kind,
            'workspace_id' => (int) $this->workspace_id,
        ];
    }
}
