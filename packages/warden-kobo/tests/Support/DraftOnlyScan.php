<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

/**
 * AST scan for the draft-only rule (design 19.10a): no call, static or dynamic, to a name that approves, executes or moves
 * money, and no DB::table('kobo_…'). Class-level arch rules cannot see a method name, so this reads the syntax tree.
 */
final class DraftOnlyScan
{
    public const FORBIDDEN = ['approve', 'execute', 'apply', 'placeHold', 'capture', 'refund', 'freeze', 'releaseFrozen', 'advance', 'issue', 'enter'];

    /** Classes an AI door must never name (R22, R23, design 20.13): claiming, party and grant changes are a person's actions. */
    public const FORBIDDEN_CLASSES = ['Invites', 'CarrierLinks', 'Parties', 'Grants', 'PartyGate'];

    /** @return list<string> "line N: reason" for each offence */
    public static function violations(string $code): array
    {
        $ast = (new ParserFactory())->createForNewestSupportedVersion()->parse($code) ?? [];
        $out = [];
        foreach ((new NodeFinder())->findInstanceOf($ast, Name::class) as $name) {
            if (in_array($name->getLast(), self::FORBIDDEN_CLASSES, true)) {
                $out[] = "line {$name->getStartLine()}: forbidden class {$name->getLast()}";
            }
        }
        foreach ((new NodeFinder())->findInstanceOf($ast, Node\Expr::class) as $node) {
            if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall) {
                if (! $node->name instanceof Identifier) {
                    $out[] = "line {$node->getStartLine()}: dynamic method call";

                    continue;
                }
                if (in_array($node->name->toString(), self::FORBIDDEN, true)) {
                    $out[] = "line {$node->getStartLine()}: call to {$node->name->toString()}()";
                }
                if ($node instanceof StaticCall && $node->class instanceof Name && $node->class->getLast() === 'DB' && $node->name->toString() === 'table') {
                    $arg = $node->args[0]->value ?? null;
                    if (! $arg instanceof String_ || str_starts_with($arg->value, 'kobo_')) {
                        $out[] = "line {$node->getStartLine()}: DB::table on a ledger table";
                    }
                }
            } elseif ($node instanceof FuncCall) {
                // Calling a closure (`$next($request)` in middleware) names no method, so it cannot reach the gate;
                // dynamic *method* calls are refused above, as the mcp-draft-only hook does.
                if ($node->name instanceof Name && in_array($node->name->toString(), self::FORBIDDEN, true)) {
                    $out[] = "line {$node->getStartLine()}: call to {$node->name->toString()}()";
                }
            }
        }

        return $out;
    }

    /** @return list<string> the names of methods called on anything, for the "exactly these Warden methods" check */
    public static function methodsCalled(string $code): array
    {
        $ast = (new ParserFactory())->createForNewestSupportedVersion()->parse($code) ?? [];
        $names = [];
        foreach ((new NodeFinder())->find($ast, fn (Node $n): bool => $n instanceof MethodCall || $n instanceof StaticCall) as $node) {
            if ($node->name instanceof Identifier) {
                $names[] = $node->name->toString();
            }
        }
        sort($names);

        return array_values(array_unique($names));
    }
}
