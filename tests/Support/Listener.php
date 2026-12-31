<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Support;

use PDepend\Metrics\Analyzer;
use PDepend\Metrics\AnalyzerListener;
use PDepend\Source\AST\AbstractASTArtifact;
use PDepend\Source\ASTVisitor\AbstractASTVisitListener;

final class Listener extends AbstractASTVisitListener implements AnalyzerListener
{
    /**
     * @var list<string>
     */
    public array $events = [];

    public function startAnalyzer(Analyzer $analyzer): void
    {
        $this->events[] = 'start';
    }

    public function endAnalyzer(Analyzer $analyzer): void
    {
        $this->events[] = 'end';
    }

    protected function startVisitNode(AbstractASTArtifact $node): void
    {
        $this->events[] = '+' . $node->getImage();
    }

    protected function endVisitNode(AbstractASTArtifact $node): void
    {
        $this->events[] = '-' . $node->getImage();
    }
}
