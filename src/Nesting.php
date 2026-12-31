<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity;

use PDepend\Source\AST\ASTBreakStatement;
use PDepend\Source\AST\ASTCatchStatement;
use PDepend\Source\AST\ASTClosure;
use PDepend\Source\AST\ASTConditionalExpression;
use PDepend\Source\AST\ASTContinueStatement;
use PDepend\Source\AST\ASTGotoStatement;
use PDepend\Source\AST\ASTMatchBlock;
use PDepend\Source\AST\ASTNode;
use PDepend\Source\AST\ASTSwitchLabel;
use PDepend\Source\AST\ASTSwitchStatement;

final class Nesting
{
    /**
     * @return array{int, int}
     */
    public static function forNode(ASTNode $node, int $depth): array
    {
        return match (true) {
            $node instanceof ASTSwitchStatement => [1 + $depth, $depth],
            $node instanceof ASTSwitchLabel,
            $node instanceof ASTClosure => [0, $depth + 1],
            $node instanceof ASTCatchStatement,
            $node instanceof ASTMatchBlock,
            $node instanceof ASTConditionalExpression => [1 + $depth, $depth + 1],
            $node instanceof ASTBreakStatement,
            $node instanceof ASTContinueStatement => [(int) ([] !== $node->getChildren()), $depth],
            $node instanceof ASTGotoStatement => [1, $depth],
            default => [0, $depth],
        };
    }
}
