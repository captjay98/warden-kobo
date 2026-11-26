<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\SettingsRequest;
use App\Http\Resources\UserResource;
use App\Services\Settings\SettingsService;
use Illuminate\Http\JsonResponse;

/** The member's own settings over /api/v1 (design §8): `PATCH /api/v1/settings`. */
final class SettingsController extends ApiController
{
    public function __construct(private readonly SettingsService $settings) {}

    public function update(SettingsRequest $request): JsonResponse
    {
        $result = $this->settings->update($request->user(), $request->validated());

        return $this->envelope([
            'updated' => $result['updated'],
            'user' => new UserResource($result['user']),
        ]);
    }
}
