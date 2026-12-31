<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity;

use PDepend\Metrics\Analyzer as AnalyzerInterface;
use PDepend\Metrics\AnalyzerFactory as BaseFactory;
use PDepend\Report\ReportGenerator;
use PDepend\Report\Summary\Xml;

use function array_filter;

final class Factory extends BaseFactory
{
    private ?BaseFactory $inner = null;

    public function decorate(BaseFactory $inner): void
    {
        $this->inner = $inner;
    }

    /**
     * @param ReportGenerator[] $generators
     * @return AnalyzerInterface[]
     */
    public function createRequiredForGenerators(array $generators): array
    {
        $analyzers = $this->inner?->createRequiredForGenerators($generators)
            ?? parent::createRequiredForGenerators($generators);

        if ([] !== array_filter($generators, static fn (ReportGenerator $report): bool => $report instanceof Xml)) {
            $analyzers[Analyzer::class] = new Analyzer();
        }

        return $analyzers;
    }
}
