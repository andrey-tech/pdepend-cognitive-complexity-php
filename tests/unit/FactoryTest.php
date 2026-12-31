<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Unit;

use AndreyTech\Pdepend\CognitiveComplexity\Analyzer;
use AndreyTech\Pdepend\CognitiveComplexity\Extension;
use AndreyTech\Pdepend\CognitiveComplexity\Factory;
use Exception;
use PDepend\Application;
use PDepend\Report\Summary\Xml;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class FactoryTest extends TestCase
{
    public function testExtensionName(): void
    {
        self::assertSame('cognitive_complexity', Extension::create()->getName());
    }

    /**
     * @throws Exception
     */
    public function testOtherReportsDoNotPayForComplexity(): void
    {
        $app = new Application();
        $inner = $app->getAnalyzerFactory();
        $factory = new Factory(new ContainerBuilder());
        self::assertSame([], $factory->createRequiredForGenerators([]));
        $factory->decorate($inner);
        $report = $app->getReportGeneratorFactory()->createGenerator('jdepend-xml', 'unused.xml');

        self::assertSame([], $factory->createRequiredForGenerators([]));
        $expected = $inner->createRequiredForGenerators([$report]);
        self::assertSame($expected, $factory->createRequiredForGenerators([$report]));
    }

    /**
     * @throws Exception
     */
    public function testDecorationPreservesAllRequestedAnalyzersAndAddsOneInstance(): void
    {
        $app = new Application();
        $inner = $app->getAnalyzerFactory();
        $factory = new Factory(new ContainerBuilder());
        $factory->decorate($inner);
        $other = $app->getReportGeneratorFactory()->createGenerator('jdepend-xml', 'unused.xml');
        $reports = [$other, new Xml(), new Xml()];
        $expected = $inner->createRequiredForGenerators($reports);
        $actual = $factory->createRequiredForGenerators($reports);
        self::assertArrayHasKey(Analyzer::class, $actual);
        self::assertInstanceOf(Analyzer::class, $actual[Analyzer::class]);
        unset($actual[Analyzer::class]);

        self::assertSame($expected, $actual);
    }
}
