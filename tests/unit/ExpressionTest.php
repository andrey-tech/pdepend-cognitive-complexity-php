<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Unit;

use AndreyTech\Pdepend\CognitiveComplexity\Calculator;
use AndreyTech\Pdepend\CognitiveComplexity\Tests\Support\Parser;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function sprintf;

final class ExpressionTest extends TestCase
{
    #[DataProvider('expressionDataProvider')]
    public function testScore(string $expression, int $score): void
    {
        $function = Parser::first(sprintf('function sample() { return %s; }', $expression));

        self::assertSame($score, (new Calculator())->calculate($function));
    }

    /**
     * @return Generator<string, array{string, int}>
     */
    public static function expressionDataProvider(): Generator
    {
        yield 'same operator' => ['$a && $b && $c', 1];
        yield 'successive groups' => ['$a && $b && $c || $d || $e && $f', 3];
        yield 'AND aliases' => ['$a && $b and $c', 1];
        yield 'OR aliases' => ['$a || $b or $c', 1];
        yield 'keyword operators' => ['$a and $b or $c xor $d xor $e', 3];
        yield 'parentheses preserve sequences' => ['($a && $b) && ($c && $d)', 1];
        yield 'mixed inner group' => ['$a && ($b || $c) && $d', 3];
        yield 'negation opens an independent sequence' => ['$a && !($b && $c) && $d', 2];
        yield 'negated operand' => ['$a || !$b || $c', 1];
        yield 'logical operations in independent arguments' => ['$a && check($b && $c, $d && $e) && $f', 3];
        yield 'independent ternary arms' => ['$a && $b ? $c && $d : $e && $f', 4];
        yield 'coalescing and nullsafe access' => ['$a?->get() ?? $b ?? $c', 0];
        yield 'grouped ternary condition' => ['($a && $b ? $c : $d) && $e', 3];
        yield 'independent sides of coalescing' => ['$a && $b ?? $c && $d', 2];
        yield 'parenthesized coalescing' => ['$a && ($b ?? $c && $d) && $e', 2];
        yield 'mixed sequences around a ternary' => ['$a && ($b && $c ? $d : $e) && $f', 3];
        yield 'short ternary' => ['$a ?: $b', 1];
        yield 'match arms and arrow function' => ['match ($a) { 1, 2 => fn() => $b ? $c : $d, default => 0 }', 4];
        yield 'anonymous constructor argument and nested method' => [
            'new class($a && $b) { function foo() { if ($c) {} } }',
            3,
        ];
    }
}
