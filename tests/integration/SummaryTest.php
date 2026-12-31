<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Integration;

use AndreyTech\Pdepend\CognitiveComplexity\Factory;
use DOMDocument;
use DOMXPath;
use Exception;
use PDepend\Application;
use PDepend\Report\Summary\Xml;
use PHPUnit\Framework\TestCase;

use function dirname;
use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class SummaryTest extends TestCase
{
    /**
     * @throws Exception
     */
    public function testStandardXmlIncludesCrossFileRecursionAndOriginalMetrics(): void
    {
        $app = new Application();
        $app->setConfigurationFile(dirname(__DIR__, 2) . '/pdepend.yml');
        self::assertInstanceOf(Factory::class, $app->getAnalyzerFactory());
        $first = self::temporaryFile();
        $second = self::temporaryFile();
        $output = self::temporaryFile();

        try {
            file_put_contents($first, <<<'PHP'
                <?php
                namespace Example;
                function walk($n) {
                    if ($n > 0 && $n < 10) {
                        return Step::next($n - 1);
                    }
                    return 0;
                }
                PHP);
            file_put_contents($second, <<<'PHP'
                <?php
                namespace Example;
                class Step {
                    public static function next($n) {
                        return walk($n);
                    }

                    public function sum($rows) {
                        $sum = 0;
                        foreach ($rows as $row) {
                            if ($row) { $sum += $row; }
                        }
                        return $sum;
                    }
                }
                PHP);

            $report = $app->getReportGeneratorFactory()->createGenerator('summary-xml', $output);
            self::assertSame(Xml::class, $report::class);
            $engine = $app->getEngine();
            $engine->setThreads(1);
            $engine->addFile($first);
            $engine->addFile($second);
            $engine->addReportGenerator($report);
            $engine->analyze();

            $document = new DOMDocument();
            self::assertTrue($document->load($output));
            $xpath = new DOMXPath($document);
            self::assertSame('7', $xpath->evaluate('string(/metrics/@cogc)'));
            self::assertSame('7', $xpath->evaluate('string(//package[@name="Example"]/@cogc)'));
            self::assertSame('3', $xpath->evaluate('string(//function[@name="walk"]/@cogc)'));
            self::assertSame('4', $xpath->evaluate('string(//class[@name="Step"]/@cogc)'));
            self::assertSame('1', $xpath->evaluate('string(//method[@name="next"]/@cogc)'));
            self::assertSame('3', $xpath->evaluate('string(//method[@name="sum"]/@cogc)'));
            self::assertSame('3', $xpath->evaluate('string(//method[@name="sum"]/@ccn)'));
            self::assertTrue($xpath->evaluate('boolean(//function[@name="walk"]/@npath)'));
        } finally {
            unlink($first);
            unlink($second);
            unlink($output);
        }
    }

    private static function temporaryFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'pdepend');
        self::assertNotFalse($path);

        return $path;
    }
}
