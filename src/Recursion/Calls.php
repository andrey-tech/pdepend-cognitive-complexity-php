<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Recursion;

use PDepend\Source\AST\ASTArguments;
use PDepend\Source\AST\ASTCallable;
use PDepend\Source\AST\ASTClassOrInterfaceReference;
use PDepend\Source\AST\ASTFunctionPostfix;
use PDepend\Source\AST\ASTIdentifier;
use PDepend\Source\AST\ASTInvocation;
use PDepend\Source\AST\ASTMemberPrimaryPrefix;
use PDepend\Source\AST\ASTMethodPostfix;
use PDepend\Source\AST\ASTNode;
use PDepend\Source\AST\ASTSelfReference;
use PDepend\Source\AST\ASTVariable;

use function sprintf;

final class Calls
{
    public function __construct(
        private readonly ?string $scope,
    ) {
    }

    /**
     * @return list<string>
     */
    public function targets(ASTNode $node): array
    {
        $targets = [];
        $this->collect($node, $targets);

        return $targets;
    }

    /**
     * @param list<string> $targets
     */
    private function collect(ASTNode $node, array &$targets): void
    {
        foreach ($node->getChildren() as $child) {
            if ($child instanceof ASTCallable) {
                continue;
            }

            $target = match (true) {
                $child instanceof ASTFunctionPostfix && self::isInvocation($child) => $child->getImage(),
                $child instanceof ASTMemberPrimaryPrefix => $this->method($child),
                default => null,
            };

            if (null !== $target) {
                $targets[] = $target;
            }

            $this->collect($child, $targets);
        }
    }

    private function method(ASTMemberPrimaryPrefix $prefix): ?string
    {
        $receiver = $prefix->getChild(0);
        $class = match (true) {
            $receiver instanceof ASTSelfReference,
            $receiver instanceof ASTVariable && '$this' === $receiver->getImage() => $this->scope,
            $receiver instanceof ASTClassOrInterfaceReference => $receiver->getImage(),
            default => null,
        };

        if (null === $class) {
            return null;
        }

        $member = $prefix->getChild(1);

        if ($member instanceof ASTMemberPrimaryPrefix) {
            $member = $member->getChild(0);
        }

        if (!$member instanceof ASTMethodPostfix || !self::isInvocation($member)) {
            return null;
        }

        return sprintf('%s::%s', $class, $member->getImage());
    }

    private static function isInvocation(ASTInvocation $call): bool
    {
        $arguments = $call->getChild(1);

        return $call->getChild(0) instanceof ASTIdentifier
            && ASTArguments::class === $arguments::class
            && !$arguments->isVariadicPlaceholder();
    }
}
