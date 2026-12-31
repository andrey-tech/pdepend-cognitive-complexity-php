<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity;

use AndreyTech\Pdepend\CognitiveComplexity\Recursion\Graph;
use PDepend\Metrics\AbstractAnalyzer;
use PDepend\Metrics\AnalyzerFilterAware;
use PDepend\Metrics\AnalyzerListener;
use PDepend\Metrics\AnalyzerNodeAware;
use PDepend\Metrics\AnalyzerProjectAware;
use PDepend\Source\AST\AbstractASTCallable;
use PDepend\Source\AST\AbstractASTType;
use PDepend\Source\AST\ASTArtifact;
use PDepend\Source\AST\ASTArtifactList;
use PDepend\Source\AST\ASTNamespace;
use PDepend\Source\ASTVisitor\ASTVisitListener;
use PDepend\TextUI\ResultPrinter;

final class Analyzer extends AbstractAnalyzer implements
    AnalyzerFilterAware,
    AnalyzerNodeAware,
    AnalyzerProjectAware
{
    /**
     * @var array<string, int>
     */
    private array $scores = [];

    private int $total = 0;

    private ?Progress $progress = null;

    public function addAnalyzeListener(AnalyzerListener $listener): void
    {
        if (ResultPrinter::class === $listener::class) {
            $listener = $this->progress ??= new Progress();
        }

        parent::addAnalyzeListener($listener);
    }

    public function addVisitListener(ASTVisitListener $listener): void
    {
        if (ResultPrinter::class === $listener::class) {
            $listener = $this->progress ??= new Progress();
        }

        parent::addVisitListener($listener);
    }

    /**
     * @param ASTArtifactList<ASTNamespace> $namespaces
     */
    public function analyze(ASTArtifactList $namespaces): void
    {
        $this->fireStartAnalyzer();
        $this->scores = [];
        $this->total = 0;
        $calculator = new Calculator($this->recursion($namespaces));

        foreach ($namespaces as $namespace) {
            $score = $this->measureNamespace($namespace, $calculator);
            $this->scores[$namespace->getId()] = $score;
            $this->total += $score;
        }

        $this->fireEndAnalyzer();
    }

    /**
     * @return array<string, int>
     */
    public function getNodeMetrics(ASTArtifact $artifact): array
    {
        $id = $artifact->getId();

        return isset($this->scores[$id]) ? self::metrics($this->scores[$id]) : [];
    }

    /**
     * @return array<string, int>
     */
    public function getProjectMetrics(): array
    {
        return self::metrics($this->total);
    }

    /**
     * @return array{cogc: int}
     */
    private static function metrics(int $score): array
    {
        return ['cogc' => $score];
    }

    /**
     * @param ASTArtifactList<ASTNamespace> $namespaces
     * @return array<string, true>
     */
    private function recursion(ASTArtifactList $namespaces): array
    {
        $graph = new Graph();

        foreach ($namespaces as $namespace) {
            foreach ($namespace->getFunctions() as $function) {
                $graph->add($function);
            }

            foreach ($namespace->getTypes() as $type) {
                foreach ($type->getMethods() as $method) {
                    $graph->add($method);
                }
            }
        }

        return $graph->participants();
    }

    private function measureNamespace(ASTNamespace $namespace, Calculator $calculator): int
    {
        $sum = 0;

        foreach ($namespace->getFunctions() as $function) {
            $this->fireStartFunction($function);
            $score = $calculator->calculate($function);
            $this->scores[$function->getId()] = $score;
            $this->fireEndFunction($function);

            if ([] === $function->getParentsOfType(AbstractASTCallable::class)) {
                $sum += $score;
            }
        }

        foreach ($namespace->getTypes() as $type) {
            $score = $this->measureType($type, $calculator);
            $this->scores[$type->getId()] = $score;
            $sum += $score;
        }

        return $sum;
    }

    private function measureType(AbstractASTType $type, Calculator $calculator): int
    {
        $sum = 0;

        foreach ($type->getMethods() as $method) {
            $this->fireStartMethod($method);
            $score = $calculator->calculate($method);
            $this->scores[$method->getId()] = $score;
            $sum += $score;
            $this->fireEndMethod($method);
        }

        return $sum;
    }
}
