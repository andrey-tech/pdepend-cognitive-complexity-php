<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Unit\Recursion;

use AndreyTech\Pdepend\CognitiveComplexity\Recursion\Graph;
use AndreyTech\Pdepend\CognitiveComplexity\Tests\Support\Parser;
use Generator;
use InvalidArgumentException;
use PDepend\Source\AST\ASTFunction;
use PDepend\Source\AST\ASTMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function count;
use function in_array;
use function ksort;

final class GraphTest extends TestCase
{
    /**
     * @param list<string> $recursive
     */
    #[DataProvider('participantsDataProvider')]
    public function testParticipants(string $source, array $recursive): void
    {
        $graph = new Graph();
        $expected = [];

        foreach (Parser::callables($source) as $callable) {
            $graph->add($callable);

            if (in_array($callable->getImage(), $recursive, true)) {
                $expected[$callable->getId()] = true;
            }
        }

        $actual = $graph->participants();
        ksort($expected);
        ksort($actual);

        self::assertCount(count($recursive), $expected);
        self::assertSame($expected, $actual);
    }

    /**
     * @return Generator<string, array{source: string, recursive: list<string>}>
     */
    public static function participantsDataProvider(): Generator
    {
        yield 'directed acyclic graph with a common leaf' => [
            'source' => 'function a() { b(); c(); } function b() { c(); } function c() {}',
            'recursive' => [],
        ];

        yield 'unresolved shared target cannot form a cycle' => [
            'source' => 'function starter() { external(); } function another() { external(); }',
            'recursive' => [],
        ];

        yield 'duplicate calls and direct recursion' => [
            'source' => 'function fibonacci($n) { return fibonacci($n - 1) + fibonacci($n - 2); }',
            'recursive' => ['fibonacci'],
        ];

        yield 'only members of each cycle' => [
            'source' => <<<'PHP'
                function start() { first(); }
                function first() { second(); }
                function second() { third(); tail(); }
                function third() { first(); third(); }
                function tail() { sink(); }
                function sink() { sink(); }
                PHP,
            'recursive' => ['first', 'second', 'third', 'sink'],
        ];

        yield 'fully qualified names and case insensitive lookup' => [
            'source' => <<<'PHP'
                namespace Demo;
                function left() { RIGHT(); }
                function right() { \DEMO\Left(); }
                function outside() { \Elsewhere\outside(); }
                PHP,
            'recursive' => ['left', 'right'],
        ];

        yield 'unqualified and named class in a namespace' => [
            'source' => <<<'PHP'
                namespace Example;
                class Pipeline {
                    public static function build() { Pipeline::build()->finish(); }
                    public function next() { $this->build()->next(); }
                }
                PHP,
            'recursive' => ['build'],
        ];

        yield 'method calls within a class' => [
            'source' => <<<'PHP'
                namespace Demo;
                class Walker {
                    function walk() { $this->step(); }
                    function step() { $this?->WALK(); }
                    static function climb() { self::jump(); }
                    static function jump() { static::climb(); }
                    static function halt() { Walker::halt(); }
                }
                PHP,
            'recursive' => ['walk', 'step', 'climb', 'jump', 'halt'],
        ];

        yield 'cycle through a function and multiple classes' => [
            'source' => <<<'PHP'
                namespace Demo;
                function run() { Worker::start(); }
                class Worker { static function start() { \Demo\Handler::finish(); } }
                class Handler { static function finish() { run(); } }
                PHP,
            'recursive' => ['run', 'start', 'finish'],
        ];

        yield 'unknown receivers and callable references' => [
            'source' => <<<'PHP'
                function build() { return build(...); }
                class Factory {
                    function make($other) {
                        $other->make();
                        $this->other->make();
                        $this->make(...);
                        return fn () => $this->make();
                    }
                }
                PHP,
            'recursive' => [],
        ];

        yield 'same method name on different classes' => [
            'source' => <<<'PHP'
                class Sender { static function send() { Queue::send(); } }
                class Queue { static function send() {} }
                PHP,
            'recursive' => [],
        ];
    }

    public function testFunctionWithoutNamespaceUsesGlobalName(): void
    {
        $function = Parser::first('function run() { run(); }');
        self::assertInstanceOf(ASTFunction::class, $function);
        $function->unsetNamespace();

        $graph = new Graph();
        $graph->add($function);

        self::assertSame([$function->getId() => true], $graph->participants());
    }

    public function testMethodRequiresDeclaringType(): void
    {
        $graph = new Graph();
        $method = new ASTMethod('run');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/\ACannot resolve a method without its declaring type\.\z/');
        $graph->add($method);
    }
}
