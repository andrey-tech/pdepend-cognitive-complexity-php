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

final class CalculatorTest extends TestCase
{
    public function testMethodWithoutBodyHasZeroComplexity(): void
    {
        $method = Parser::first('interface Example { public function unimplemented(); }');

        self::assertSame(0, (new Calculator())->calculate($method));
    }

    #[DataProvider('complexityDataProvider')]
    public function testCalculate(string $body, int $expected): void
    {
        $function = Parser::first(sprintf('function sample() { %s }', $body));

        self::assertSame($expected, (new Calculator())->calculate($function));
    }

    /**
     * @return Generator<string, array{string, int}>
     */
    public static function complexityDataProvider(): Generator
    {
        yield 'return' => ['return;', 0];
        yield 'throw' => ['throw $error;', 0];
        yield 'if' => ['if ($a) {}', 1];
        yield 'unbraced nested if' => ['if ($a) if ($b) {}', 3];
        yield 'else if' => ['if ($a) {} else if ($b) {}', 2];
        yield 'else containing a separate if' => ['if ($a) {} else { if ($b) {} }', 4];
        yield 'elseif body is at the same depth as the if body' => [
            'if ($a) {} elseif ($b) { if ($c) {} }',
            4,
        ];
        yield 'nested elseif and else have no nesting surcharge' => [
            'while ($a) { if ($b) {} elseif ($c) {} else {} }',
            5,
        ];
        yield 'depth is restored between siblings' => ['while ($a) { if ($b) {} if ($c) {} }', 5];
        yield 'ternary in an if condition' => ['if ($a ? 1 : 0) {}', 2];
        yield 'ternary as a return value' => ['return $a ? 1 : 0;', 1];
        yield 'nested ternary in the fallback' => ['return $a ? 1 : ($b ? 2 : 0);', 3];
        yield 'ternary with omitted middle operand' => ['return $value ?: 0;', 1];

        yield 'while condition stays at the enclosing depth' => ['if ($a) { while ($b ? 1 : 0) {} }', 5];
        yield 'do while body precedes the condition' => ['do { if ($a) {} } while ($b);', 3];
        yield 'do while nested in a loop' => ['while ($a) { do {} while ($b); }', 3];
        yield 'do while condition' => ['do {} while ($a ? 1 : 0);', 2];
        yield 'unbraced for with empty header' => ['for (;;) if ($a) {}', 3];
        yield 'all for header expressions stay at the enclosing depth' => [
            'for ($a ? 1 : 0; $b ? 1 : 0; $c ? 1 : 0) { if ($d) {} }',
            6,
        ];
        yield 'foreach iterable' => ['foreach ($a ? $b : $c as $item) {}', 2];
        yield 'foreach with key and unbraced body' => ['foreach ($items as $k => $v) if ($k) {}', 3];

        yield 'only catch increases depth' => [
            'try { if ($a) {} } catch (Exception $e) { if ($b) {} } finally { if ($c) {} }',
            5,
        ];
        yield 'each catch adds its own nesting surcharge' => [
            'while ($a) { try {} catch (Exception $e) {} catch (Error $e) {} }',
            5,
        ];
        yield 'switch counts once and nests statements in its cases' => [
            'switch ($a) { case 1: if ($b) {} case 2: break; default: return; }',
            3,
        ];
        yield 'switch nested in a loop' => ['while ($a) { switch ($b) { default: } }', 3];
        yield 'switch subject stays at the enclosing depth' => ['switch ($a ? 1 : 0) { default: }', 2];
        yield 'match counts once and nests arm values' => [
            'return match ($a ? 1 : 0) { 1, 2 => $b ? 1 : 0, default => 0 };',
            4,
        ];

        yield 'empty closure' => ['$f = function () {};', 0];
        yield 'closure adds depth inside a loop' => ['while ($a) { $f = function () { if ($b) {} }; }', 4];
        yield 'arrow function adds depth to its return expression' => ['$f = fn() => $a ? 1 : 0;', 2];
        yield 'plain break' => ['while ($a) { break; }', 1];
        yield 'plain continue' => ['while ($a) { continue; }', 1];
        yield 'explicit break level' => ['while ($a) { break 1; }', 2];
        yield 'explicit continue level' => ['while ($a) { continue 1; }', 2];
        yield 'jump across two loops' => ['while ($a) { while ($b) { continue 2; } }', 4];
        yield 'goto has no nesting surcharge' => ['while ($a) { if ($b) goto end; } end: return;', 4];
    }
}
