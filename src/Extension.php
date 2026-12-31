<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity;

use PDepend\DependencyInjection\Extension as BaseExtension;

final class Extension extends BaseExtension
{
    public function getName(): string
    {
        return 'cognitive_complexity';
    }
}
