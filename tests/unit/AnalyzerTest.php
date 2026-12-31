<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Unit;

use AndreyTech\Pdepend\CognitiveComplexity\Analyzer;
use AndreyTech\Pdepend\CognitiveComplexity\Tests\Support\Listener;
use AndreyTech\Pdepend\CognitiveComplexity\Tests\Support\Parser;
use PDepend\Source\AST\ASTArtifactList;
use PDepend\Source\AST\ASTCompilationUnit;
use PDepend\Source\AST\ASTNamespace;
use PDepend\TextUI\ResultPrinter;
use PHPUnit\Framework\TestCase;

final class AnalyzerTest extends TestCase
{
    public function testSharedDependencyIsNotRecursion(): void
    {
        $namespaces = Parser::parse(<<<'PHP'
            function entry() { left(); right(); }
            function left() { leaf(); }
            function right() { leaf(); }
            function leaf() {}
            PHP);
        $analyzer = new Analyzer();
        $analyzer->analyze($namespaces);

        self::assertSame(['cogc' => 0], $analyzer->getProjectMetrics());
    }

    public function testEmptyAnalysisClearsPreviousResults(): void
    {
        $analyzer = new Analyzer();
        $analyzer->analyze(Parser::parse('class A { function foo() { if (true) {} } }'));
        self::assertSame(['cogc' => 1], $analyzer->getProjectMetrics());

        $package = new ASTNamespace('EmptyPackage');
        $analyzer->analyze(new ASTArtifactList([$package]));
        self::assertSame(['cogc' => 0], $analyzer->getNodeMetrics($package));

        /** @var ASTArtifactList<ASTNamespace> $empty */
        $empty = new ASTArtifactList([]);
        $analyzer->analyze($empty);
        self::assertSame(['cogc' => 0], $analyzer->getProjectMetrics());
        self::assertSame([], $analyzer->getNodeMetrics($package));
    }

    public function testRecursionAndStructureAreSummedOncePerLevel(): void
    {
        $namespaces = Parser::parse(<<<'PHP'
            namespace One;
            function left() { if (true) { \Two\Right::go(); } }
            function single() { if (false) {} }
            namespace Two;
            class Right {
                static function go() { \One\left(); }
                function stop() { if (true) {} else {} }
            }
            class EmptyType {}
            trait Common { function test() { while (false) {} } }
            PHP);
        $analyzer = new Analyzer();
        $analyzer->analyze($namespaces);
        $nodes = [];

        foreach ($namespaces as $namespace) {
            $nodes[$namespace->getImage()] = $analyzer->getNodeMetrics($namespace);

            foreach ($namespace->getTypes() as $type) {
                $nodes[$type->getImage()] = $analyzer->getNodeMetrics($type);

                foreach ($type->getMethods() as $method) {
                    $nodes[$method->getImage()] = $analyzer->getNodeMetrics($method);
                }
            }

            foreach ($namespace->getFunctions() as $function) {
                $nodes[$function->getImage()] = $analyzer->getNodeMetrics($function);
            }
        }

        self::assertEquals([
            'One' => ['cogc' => 3],
            'left' => ['cogc' => 2],
            'single' => ['cogc' => 1],
            'Two' => ['cogc' => 4],
            'Right' => ['cogc' => 3],
            'go' => ['cogc' => 1],
            'stop' => ['cogc' => 2],
            'EmptyType' => ['cogc' => 0],
            'Common' => ['cogc' => 1],
            'test' => ['cogc' => 1],
        ], $nodes);
        self::assertSame(['cogc' => 7], $analyzer->getProjectMetrics());
        self::assertSame([], $analyzer->getNodeMetrics(new ASTCompilationUnit(null)));
    }

    public function testNestedFunctionCountsOnceInTheProject(): void
    {
        $namespaces = Parser::parse(<<<'PHP'
            function host() {
                if (true) {
                    function nested() { if (false) { nested(); } }
                }
            }
            PHP);
        $analyzer = new Analyzer();
        $analyzer->analyze($namespaces);
        $scores = [];

        foreach ($namespaces as $namespace) {
            foreach ($namespace->getFunctions() as $function) {
                $scores[$function->getImage()] = $analyzer->getNodeMetrics($function);
            }
        }

        self::assertEquals(['host' => ['cogc' => 5], 'nested' => ['cogc' => 2]], $scores);
        self::assertSame(['cogc' => 5], $analyzer->getProjectMetrics());
    }

    public function testCliProgressUsesMetricNameAndResetsCounterBetweenRuns(): void
    {
        $namespaces = Parser::parse('function bar() {} class A { function foo() {} }');
        $printer = new ResultPrinter();
        $analyzer = new Analyzer();
        $analyzer->addAnalyzeListener($printer);
        $analyzer->addVisitListener($printer);

        $this->expectOutputRegex('/\A(Calculating Cognitive Complexity metrics:\R\.*\h*2\R\R){2}\z/');

        $analyzer->analyze($namespaces);
        $analyzer->analyze($namespaces);
    }

    public function testEventsAndScoresAreScopedToOneRun(): void
    {
        $namespaces = Parser::parse('function bar() { bar(); } class A { function foo() {} }');
        $listener = new Listener();
        $analyzer = new Analyzer();
        $analyzer->addAnalyzeListener($listener);
        $analyzer->addVisitListener($listener);
        $analyzer->analyze($namespaces);

        self::assertSame(['start', '+bar', '-bar', '+foo', '-foo', 'end'], $listener->events);
        self::assertSame(['cogc' => 1], $analyzer->getProjectMetrics());

        $analyzer->analyze(Parser::parse('function simple() {}'));

        self::assertSame(['cogc' => 0], $analyzer->getProjectMetrics());

        foreach ($namespaces as $oldNamespace) {
            self::assertSame([], $analyzer->getNodeMetrics($oldNamespace));
        }
    }
}
