<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity;

use PDepend\Source\AST\ASTBooleanAndExpression;
use PDepend\Source\AST\ASTBooleanOrExpression;
use PDepend\Source\AST\ASTConditionalExpression;
use PDepend\Source\AST\ASTExpression;
use PDepend\Source\AST\ASTLogicalAndExpression;
use PDepend\Source\AST\ASTLogicalOrExpression;
use PDepend\Source\AST\ASTLogicalXorExpression;
use PDepend\Source\AST\ASTNode;

final class Sequence
{
    private ?string $previous = null;

    public function group(ASTExpression $expression): self
    {
        foreach ($expression->getChildren() as $part) {
            if ($part instanceof ASTConditionalExpression || '??' === $part->getImage()) {
                return new self();
            }
        }

        return $this;
    }

    public function increment(ASTNode $node): ?int
    {
        $operator = match ($node::class) {
            ASTBooleanAndExpression::class, ASTLogicalAndExpression::class => 'and',
            ASTBooleanOrExpression::class, ASTLogicalOrExpression::class => 'or',
            ASTLogicalXorExpression::class => 'xor',
            default => null,
        };

        if (null === $operator) {
            return null;
        }

        $increment = (int) ($operator !== $this->previous);
        $this->previous = $operator;

        return $increment;
    }
}
