<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Requests\Api\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use WardenKobo\Accounts\MemberSignIn;
use WardenKobo\Accounts\MemberSignup;
use WardenKobo\Accounts\PhoneVerification;
use WardenKobo\Auth\WkUser;

/**
 * Auth over /api/v1 (MG-R10.1): a thin Sanctum wrapper over the package `Accounts` — sign-up, sign-in
 * and the phone OTP are the package services verbatim, never re-implemented. The Bearer token exists
 * exactly once, in the response that issues it (R20.8).
 */
final class AuthController extends ApiController
{
    public function __construct(
        private readonly MemberSignup $signups,
        private readonly MemberSignIn $signins,
        private readonly PhoneVerification $verification,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->signups->register(
            (string) $request->validated('name'),
            (string) $request->validated('phone'),
            (string) $request->validated('password'),
            (string) $request->ip(),
        );

        return $this->envelope($this->issued($user), 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->signins->attempt(
            (string) $request->validated('phone'),
            (string) $request->validated('password'),
            (string) $request->ip(),
        );

        return $this->envelope($this->issued($user));
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $user = $request->user();
        $this->verification->check($user, (string) $request->validated('code'));

        return $this->envelope(['verified' => true, 'user' => new UserResource($user->refresh())]);
    }

    public function me(Request $request): JsonResponse
    {
        return $this->envelope(['user' => new UserResource($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->envelope(['message' => 'Signed out.']);
    }

    /** The one response that may carry the token: issued for the session the member just proved. */
    private function issued(WkUser $user): array
    {
        return [
            'token' => $user->createToken('api-v1')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ];
    }
}
