<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Recursion;

use InvalidArgumentException;
use PDepend\Source\AST\ASTFunction;
use PDepend\Source\AST\ASTMethod;

use function array_keys;
use function array_reverse;
use function count;
use function ltrim;
use function sprintf;
use function strtolower;

final class Graph
{
    /**
     * @var array<string, string>
     */
    private array $ids = [];

    /**
     * @var array<string, array<string, string>>
     */
    private array $outgoing = [];

    /**
     * @var array<string, array<string, string>>
     */
    private array $incoming = [];

    /**
     * @throws InvalidArgumentException
     */
    public function add(ASTFunction|ASTMethod $callable): void
    {
        $scope = null;
        $name = $callable->getImage();

        if ($callable instanceof ASTMethod) {
            $parent = $callable->getParent()
                ?? throw new InvalidArgumentException('Cannot resolve a method without its declaring type.');
            $scope = $parent->getNamespacedName();
            $name = sprintf('%s::%s', $scope, $name);
        }

        if ($callable instanceof ASTFunction) {
            $namespace = $callable->getNamespace();

            if (null !== $namespace && !$namespace->isPackageAnnotation()) {
                $name = sprintf('%s\\%s', $namespace->getImage(), $name);
            }
        }

        $source = self::normalize($name);
        $this->ids[$source] = $callable->getId();

        foreach ((new Calls($scope))->targets($callable) as $target) {
            $destination = self::normalize($target);
            $this->outgoing[$source][$destination] = $destination;
            $this->incoming[$destination][$source] = $source;
        }
    }

    /**
     * @return array<string, true>
     */
    public function participants(): array
    {
        $visited = [];
        $order = [];

        foreach (array_keys($this->ids) as $name) {
            self::visit($name, $this->outgoing, $visited, $order);
        }

        $visited = [];
        $participants = [];

        foreach (array_reverse($order) as $name) {
            $component = [];
            self::visit($name, $this->incoming, $visited, $component);

            if (isset($this->outgoing[$name][$name]) || 1 < count($component)) {
                foreach ($component as $member) {
                    $participants[$this->ids[$member]] = true;
                }
            }
        }

        return $participants;
    }

    private static function normalize(string $name): string
    {
        return strtolower(ltrim($name, '\\'));
    }

    /**
     * @param array<string, array<string, string>> $edges
     * @param array<string, true> $visited
     * @param list<string> $order
     */
    private static function visit(string $name, array $edges, array &$visited, array &$order): void
    {
        if ($visited[$name] ?? false) {
            return;
        }

        $visited[$name] = true;

        foreach ($edges[$name] ?? [] as $target) {
            self::visit($target, $edges, $visited, $order);
        }

        $order[] = $name;
    }
}
