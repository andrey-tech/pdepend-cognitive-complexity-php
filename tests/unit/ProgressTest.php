<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Unit;

use AndreyTech\Pdepend\CognitiveComplexity\Analyzer;
use AndreyTech\Pdepend\CognitiveComplexity\Progress;
use AndreyTech\Pdepend\CognitiveComplexity\Tests\Support\Parser;
use PDepend\Source\AST\ASTFunction;
use PDepend\TextUI\ResultPrinter;
use PHPUnit\Framework\TestCase;

final class ProgressTest extends TestCase
{
    public function testVisitAndEndBeforeStartAreSilent(): void
    {
        $progress = new Progress();
        $this->expectOutputString('');

        $progress->startVisitFunction(new ASTFunction('sample'));
        $progress->endAnalyzer(new Analyzer());
    }

    public function testCounterIsSharedWhenVisitListenerIsRegisteredFirst(): void
    {
        $printer = new ResultPrinter();
        $analyzer = new Analyzer();
        $analyzer->addVisitListener($printer);
        $analyzer->addAnalyzeListener($printer);

        $this->expectOutputRegex('/\ACalculating Cognitive Complexity metrics:\R\.*\h*1\R\R\z/');
        $analyzer->analyze(Parser::parse('function sample() {}'));
    }
}
