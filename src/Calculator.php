<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity;

use PDepend\Source\AST\AbstractASTCallable;
use PDepend\Source\AST\ASTDoWhileStatement;
use PDepend\Source\AST\ASTElseIfStatement;
use PDepend\Source\AST\ASTExpression;
use PDepend\Source\AST\ASTForeachStatement;
use PDepend\Source\AST\ASTForStatement;
use PDepend\Source\AST\ASTIfStatement;
use PDepend\Source\AST\ASTNode;
use PDepend\Source\AST\ASTWhileStatement;

use function array_key_last;

final class Calculator
{
    /**
     * @param array<string, true> $recursive
     */
    public function __construct(
        private readonly array $recursive = [],
    ) {
    }

    public function calculate(AbstractASTCallable $callable, int $depth = 0): int
    {
        $score = $this->children($callable, $depth);

        return isset($this->recursive[$callable->getId()]) ? $score + 1 : $score;
    }

    private function score(ASTNode $node, int $depth): int
    {
        return match (true) {
            $node instanceof ASTIfStatement => $depth + $this->branch($node, $depth),
            $node instanceof ASTForStatement,
            $node instanceof ASTForeachStatement,
            $node instanceof ASTWhileStatement => $this->loop($node, $depth),
            $node instanceof ASTDoWhileStatement => 1 + $depth
                + $this->score($node->getChild(0), $depth + 1)
                + $this->score($node->getChild(1), $depth),
            $node instanceof AbstractASTCallable => $this->calculate($node, $depth + 1),
            ASTExpression::class === $node::class => $this->expression($node, $depth, new Sequence()),
            default => $this->block($node, $depth),
        };
    }

    private function block(ASTNode $node, int $depth): int
    {
        [$increment, $childDepth] = Nesting::forNode($node, $depth);

        return $increment + $this->children($node, $childDepth);
    }

    private function branch(ASTIfStatement|ASTElseIfStatement $node, int $depth): int
    {
        $score = 1 + $this->score($node->getChild(0), $depth) + $this->score($node->getChild(1), $depth + 1);

        if (!$node->hasElse()) {
            return $score;
        }

        $alternative = $node->getChild(2);

        if ($alternative instanceof ASTElseIfStatement || $alternative instanceof ASTIfStatement) {
            return $score + $this->branch($alternative, $depth);
        }

        return $score + 1 + $this->score($alternative, $depth + 1);
    }

    private function loop(ASTNode $node, int $depth): int
    {
        $parts = $node->getChildren();
        $body = array_key_last($parts);
        $score = 1 + $depth;

        foreach ($parts as $index => $part) {
            $score += $this->score($part, $index === $body ? $depth + 1 : $depth);
        }

        return $score;
    }

    private function children(ASTNode $node, int $depth): int
    {
        $score = 0;

        foreach ($node->getChildren() as $child) {
            $score += $this->score($child, $depth);
        }

        return $score;
    }

    private function expression(ASTExpression $node, int $depth, Sequence $sequence): int
    {
        $score = 0;

        foreach ($node->getChildren() as $child) {
            if (ASTExpression::class === $child::class) {
                if ('??' === $child->getImage()) {
                    $sequence = new Sequence();
                    continue;
                }

                $score += $this->expression($child, $depth, $sequence->group($child));
                continue;
            }

            $score += $sequence->increment($child) ?? $this->score($child, $depth);
        }

        return $score;
    }
}
