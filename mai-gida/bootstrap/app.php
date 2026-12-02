<?php

use App\Exceptions\ListingNotAvailableException;
use App\Http\ApiEnvelope;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Ai\BillExtractionException;
use App\Services\Handover\ReceiptNotDueException;
use App\Services\Lettings\DoubleLettingException;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Verification\BankIdentityRefusedException;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\VerificationRefusedException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use WardenKobo\Accounts\DuplicatePhoneException;
use WardenKobo\Accounts\InvalidPhoneException;
use WardenKobo\Accounts\VerificationFailedException;
use WardenKobo\Escrow\AllocationMismatchException;
use WardenKobo\Escrow\CodesNotOpenException;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Escrow\InvalidCodeException;
use WardenKobo\Escrow\PayoutPlanException;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Http\Middleware\FontSrcSelf;
use WardenKobo\Invites\InviteRefusedException;
use WardenKobo\Parties\PartyRefusedException;
use WardenKobo\Workspace\AccountCapReachedException;
use WardenKobo\Workspace\InvalidCredentialsException;
use WardenKobo\Workspace\TooManyAttemptsException;

// A stack trace must never carry argument values: AuthController frames held the first characters of a
// password in storage/logs/laravel.log. Set here, not only in php.ini, so it also holds under `artisan
// serve`, Lambda and tests. shortcut: exceptions built before this line keep their args; none are.
ini_set('zend.exception_ignore_args', '1');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [FontSrcSelf::class]);
        $middleware->append(SecurityHeaders::class);
        // Behind CloudFront and Lambda the client address is in X-Forwarded-For; without this every user shares one rate-limit bucket.
        // The viewer's host arrives in X-Forwarded-Host (the Function URL refuses a foreign Host), and signed media links are signed for it.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PROTO);
        $middleware->throttleApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->map(
            UnauthorizedActorException::class,
            fn (UnauthorizedActorException $e) => new AccessDeniedHttpException('You are not allowed to do that on this letting.', $e),
        );
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // The standard error envelope of design §8: every refusal over /api/v1 comes back as
        // `{"ok": false, "error": {"code", "message", "fields"}}` — one shape for the Flutter
        // ApiClient, the design's own code words, a plain one-sentence message and no secret.
        $exceptions->render(function (Throwable $e, Request $request): ?JsonResponse {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            // Domain refusals → the design's codes, keeping the exception's stable reason in fields.
            $domain = [
                DoubleLettingException::class => ['DOUBLE_LETTING', 422],
                LettingRefusedException::class => ['STATE_RULE_VIOLATION', 422],
                VerificationRefusedException::class => ['STATE_RULE_VIOLATION', 422],
                BillExtractionException::class => ['VALIDATION_ERROR', 422],
                ListingNotAvailableException::class => ['STATE_RULE_VIOLATION', 409],
                ReceiptNotDueException::class => ['VALIDATION_ERROR', 409],
                CodesNotOpenException::class => ['VALIDATION_ERROR', 409],
                InvalidCodeException::class => ['VALIDATION_ERROR', 422],
                AllocationMismatchException::class => ['VALIDATION_ERROR', 422],
                PayoutPlanException::class => ['STATE_RULE_VIOLATION', 422],
                PartyRefusedException::class => ['STATE_RULE_VIOLATION', 403],
                InviteRefusedException::class => ['VALIDATION_ERROR', 422],
                InvalidCredentialsException::class => ['VALIDATION_ERROR', 422],
                DuplicatePhoneException::class => ['VALIDATION_ERROR', 422],
                InvalidPhoneException::class => ['VALIDATION_ERROR', 422],
                VerificationFailedException::class => ['VALIDATION_ERROR', 422],
                TooManyAttemptsException::class => ['VALIDATION_ERROR', 429],
                AccountCapReachedException::class => ['VALIDATION_ERROR', 422],
            ];

            // A step the deal's state does not allow (a stale screen, a double tap): a plain 422, never a 500.
            if ($e instanceof IllegalTransitionException) {
                $message = 'That step is not available at this point of the letting. Refresh the screen and try again.';
                $reason = 'wrong_step';
                if ($e->from === DealState::DisputedPendingResolution) {
                    // A time limit ran out (or a problem was reported): the letting moved to the resolver, so say so.
                    $reason = 'with_resolver';
                    $message = 'This letting is already with the resolver, because a time limit ran out or a problem was reported. This step is closed and the resolver decides what happens next.';
                } elseif ($e->from->isTerminal()) {
                    $reason = 'finished';
                    $message = 'This letting is already finished, so this step is closed.';
                }

                return ApiEnvelope::error('STATE_RULE_VIOLATION', 422, [
                    'reason' => $reason, 'state' => $e->from->value,
                    'violations' => [['code' => 'wrong_step', 'message' => $message]],
                ], $message);
            }

            foreach ($domain as $class => [$code, $status]) {
                if (! $e instanceof $class) {
                    continue;
                }

                $fields = [];
                if (property_exists($e, 'reason')) {
                    $fields['reason'] = (string) $e->{'reason'};
                }
                if (property_exists($e, 'violations') && is_array($e->{'violations'}) && $e->{'violations'} !== []) {
                    $fields['violations'] = $e->{'violations'};
                }

                // A refused account says what to do next (screen 04): the name is not theirs, or the account belongs to another member.
                if ($e instanceof BankIdentityRefusedException && in_array($e->reason, ['name_mismatch', 'account_taken'], true)) {
                    $next = $e->reason === 'name_mismatch' ? BankIdentityService::NAME_MISMATCH_NEXT_STEP : BankIdentityService::ACCOUNT_TAKEN_NEXT_STEP;
                    $fields['next_step'] = $next;

                    return ApiEnvelope::error($code, $status, $fields, $next);
                }

                // A member with no bank account of their own is told how to go on (a caretaker is paid nothing, yet needs one to be a party).
                if ($e instanceof PartyRefusedException && $e->reason === 'no_payout_account') {
                    $fields['next_step'] = 'Save a bank account in your own name first, or ask the landlord to name someone else.';
                }

                return ApiEnvelope::error($code, $status, $fields, $e->getMessage());
            }

            if ($e instanceof ValidationException) {
                return ApiEnvelope::error('VALIDATION_ERROR', 422, $e->errors());
            }

            if ($e instanceof ModelNotFoundException) {
                return ApiEnvelope::error('NOT_FOUND', 404);
            }

            if ($e instanceof AuthenticationException) {
                return ApiEnvelope::error('UNAUTHENTICATED', 401, [], 'Sign in to continue.');
            }

            if ($e instanceof HttpException) {
                $status = $e->getStatusCode();

                // The rate limit: say how long to wait (its Retry-After) and keep the header for clients.
                $wait = (int) ($e->getHeaders()['Retry-After'] ?? 0);
                if ($status === 429 && $wait > 0) {
                    $unit = $wait >= 120 ? intdiv($wait + 59, 60).' minutes' : $wait.' second'.($wait === 1 ? '' : 's');

                    return ApiEnvelope::error('VALIDATION_ERROR', 429, ['retry_after' => (string) $wait], "Too many requests. Wait about {$unit}, then try again.")
                        ->withHeaders(['Retry-After' => (string) $wait]);
                }
                $code = match (true) {
                    $status === 404 => 'NOT_FOUND',
                    $status === 403 || $status === 401 => 'STATE_RULE_VIOLATION',
                    default => 'VALIDATION_ERROR',
                };

                return ApiEnvelope::error($code, $status, [], $e->getMessage() !== '' ? $e->getMessage() : 'The request was refused.');
            }

            return null; // anything else renders Laravel's default (a 500 with no internals)
        });
    })->create();
