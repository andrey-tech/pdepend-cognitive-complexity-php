<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Unit;

use AndreyTech\Pdepend\CognitiveComplexity\Nesting;
use PDepend\Source\AST\ASTBreakStatement;
use PDepend\Source\AST\ASTContinueStatement;
use PDepend\Source\AST\ASTGotoStatement;
use PDepend\Source\AST\ASTLiteral;
use PHPUnit\Framework\TestCase;

final class NestingTest extends TestCase
{
    public function testJumpsKeepTheCurrentDepthAndHaveNoNestingPenalty(): void
    {
        $break = new ASTBreakStatement('break');
        $continue = new ASTContinueStatement('continue');
        $continue->addChild(new ASTLiteral('2'));

        self::assertSame([0, 3], Nesting::forNode($break, 3));
        self::assertSame([1, 3], Nesting::forNode($continue, 3));
        self::assertSame([1, 3], Nesting::forNode(new ASTGotoStatement('goto'), 3));
    }
}
