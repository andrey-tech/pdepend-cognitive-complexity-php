<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Unit\Recursion;

use AndreyTech\Pdepend\CognitiveComplexity\Recursion\Calls;
use AndreyTech\Pdepend\CognitiveComplexity\Tests\Support\Parser;
use PHPUnit\Framework\TestCase;

final class CallsTest extends TestCase
{
    public function testResolvesOnlyNamedCallsWithKnownReceivers(): void
    {
        $caller = Parser::first(<<<'PHP'
            class Worker {
                function run($name) {
                    $name();
                    $this->$name();
                    $this->start()->run()->finish();
                    $this->next->start();
                    $this->property;
                    $this->reference(...);
                    static::send(collect());
                    forward(...arguments());
                }
            }
            PHP);

        $targets = (new Calls('Worker'))->targets($caller);

        self::assertSame(
            ['Worker::start', 'Worker::send', 'collect', 'forward', 'arguments'],
            $targets
        );
    }

    public function testMatchContainsCallsButIsNotAnInvocation(): void
    {
        $caller = Parser::first(<<<'PHP'
            function decide() {
                return match (choice()) {
                    1 => accepted(),
                    default => rejected(),
                };
            }
            PHP);

        $targets = (new Calls(null))->targets($caller);

        self::assertSame(['choice', 'accepted', 'rejected'], $targets);
    }

    public function testSkipsClosureBodyAndVisitsFollowingArguments(): void
    {
        $caller = Parser::first(<<<'PHP'
            function dispatch() {
                return array_map(fn ($item) => transform($item), provide());
            }
            PHP);

        $targets = (new Calls(null))->targets($caller);

        self::assertSame(['array_map', 'provide'], $targets);
    }
}
