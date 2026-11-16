<?php

declare(strict_types=1);

namespace WardenKobo\Testing;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\UnauthorizedActorException;

/**
 * The security matrix of design 20.13, written once for both apps (tasks 17.4 and 18.4). An app gives one call (a route or a
 * Livewire action on a deal) and the actors; the matrix runs the call as each actor and reports every outcome that is not the
 * expected one, and every refused actor that changed anything.
 *
 *   signed out -> redirect        non-party member -> not_found       party in the wrong role -> unauthorized
 *   judge -> not_found            other kind of account -> not_found  party in the right role -> ok (run last)
 */
final class PartyRouteMatrix
{
    public const EXPECTED = [
        'signed_out' => 'redirect',
        'non_party' => 'not_found',
        'wrong_role' => 'unauthorized',
        'judge' => 'not_found',
        'other_kind' => 'not_found',
        'right_party' => 'ok',
    ];

    /** The outcome class of a call: a response status or a thrown refusal. */
    public static function classify(callable $call): string
    {
        try {
            $result = $call();
        } catch (NotFoundHttpException) {
            return 'not_found';
        } catch (UnauthorizedActorException) {
            return 'unauthorized';
        } catch (AuthenticationException) {
            return 'redirect';
        } catch (Throwable $e) {
            return 'error:'.$e::class;
        }
        if ($result instanceof TestResponse || $result instanceof Response || $result instanceof HttpResponse) {
            $status = $result instanceof TestResponse ? $result->getStatusCode() : $result->getStatusCode();

            return match (true) {
                in_array($status, [301, 302, 303, 307, 308, 401], true) => 'redirect',
                $status === 404 => 'not_found',
                $status === 403 => 'unauthorized',
                $status >= 200 && $status < 300 => 'ok',
                default => 'status:'.$status,
            };
        }

        return 'ok';
    }

    /**
     * @param  callable(?WkUser): mixed  $call  performs the request or action as the given user (null is signed out)
     * @param  array{non_party: WkUser, wrong_role: WkUser, right_party: WkUser, judge: WkUser, other_kind: WkUser}  $actors
     * @param  callable(): mixed  $snapshot  anything that must not change for a refused actor: ledger and event counts, state
     * @return list<string> one message per failure; empty when the matrix holds
     */
    public static function failures(callable $call, array $actors, callable $snapshot): array
    {
        $out = [];
        $order = ['signed_out', 'non_party', 'wrong_role', 'judge', 'other_kind', 'right_party'];
        foreach ($order as $who) {
            $before = json_encode($snapshot());
            $got = self::classify(fn () => $call($who === 'signed_out' ? null : $actors[$who]));
            $expected = self::EXPECTED[$who];
            if ($got !== $expected) {
                $out[] = "{$who}: expected {$expected}, got {$got}";
            }
            if ($who !== 'right_party' && json_encode($snapshot()) !== $before) {
                $out[] = "{$who}: a refused call changed the ledger, the events or the deal";
            }
        }

        return $out;
    }

    /**
     * Sweep-on-read lint (R27.1, task 16B.1): the GET routes of an app that show a deal and do not run the SweepOnRead
     * middleware. An app passes a route-name prefix list (or a test passes a custom filter) and fails on a non-empty answer.
     *
     * @param  list<string>  $namePrefixes  e.g. ['deal.', 'my-deals']
     * @return list<string> names of the routes that lack the middleware
     */
    public static function routesWithoutSweep(array $namePrefixes): array
    {
        $missing = [];
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! in_array('GET', $route->methods(), true) || ! array_filter($namePrefixes, fn (string $p): bool => str_starts_with($name, $p))) {
                continue;
            }
            if (! in_array(\WardenKobo\Http\Middleware\SweepOnRead::class, app('router')->gatherRouteMiddleware($route), true)) {
                $missing[] = $name;
            }
        }

        return $missing;
    }
}
