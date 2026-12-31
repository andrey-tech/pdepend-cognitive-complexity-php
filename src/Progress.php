<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity;

use PDepend\Metrics\Analyzer as AnalyzerInterface;
use PDepend\Metrics\AnalyzerListener;
use PDepend\Source\AST\AbstractASTArtifact;
use PDepend\Source\ASTVisitor\AbstractASTVisitListener;
use PDepend\TextUI\ResultPrinter;

final class Progress extends AbstractASTVisitListener implements AnalyzerListener
{
    private ?ResultPrinter $counter = null;

    public function startAnalyzer(AnalyzerInterface $analyzer): void
    {
        $this->counter = new ResultPrinter();
        echo "Calculating Cognitive Complexity metrics:\n";
    }

    protected function startVisitNode(AbstractASTArtifact $node): void
    {
        $this->counter?->startVisitNode($node);
    }

    public function endAnalyzer(AnalyzerInterface $analyzer): void
    {
        $this->counter?->endAnalyzer($analyzer);
    }
}
