<?php

/*
 * SPDX-FileCopyrightText: Copyright (c) 2026 andrey-tech <https://github.com/andrey-tech/>
 * SPDX-License-Identifier: MIT
 */

declare(strict_types=1);

namespace AndreyTech\Pdepend\CognitiveComplexity\Tests\Support;

use Exception;
use PDepend\Source\AST\ASTArtifactList;
use PDepend\Source\AST\ASTFunction;
use PDepend\Source\AST\ASTMethod;
use PDepend\Source\AST\ASTNamespace;
use PDepend\Source\Language\PHP\PHPBuilder;
use PDepend\Source\Language\PHP\PHPParserGeneric;
use PDepend\Source\Language\PHP\PHPTokenizerInternal;
use PDepend\Util\Cache\Driver\MemoryCacheDriver;
use RuntimeException;

use function file_put_contents;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class Parser
{
    public static function first(string $source): ASTFunction|ASTMethod
    {
        return self::callables($source)[0] ?? throw new RuntimeException('Expected a function or method.');
    }

    /**
     * @return list<ASTFunction|ASTMethod>
     */
    public static function callables(string $source): array
    {
        $callables = [];

        foreach (self::parse($source) as $namespace) {
            foreach ($namespace->getFunctions() as $function) {
                $callables[] = $function;
            }

            foreach ($namespace->getTypes() as $type) {
                foreach ($type->getMethods() as $method) {
                    $callables[] = $method;
                }
            }
        }

        return $callables;
    }

    /**
     * @return ASTArtifactList<ASTNamespace>
     */
    public static function parse(string $source): ASTArtifactList
    {
        $path = tempnam(sys_get_temp_dir(), 'cogc');

        if (false === $path) {
            throw new RuntimeException('Unable to create the PHP fixture.');
        }

        try {
            file_put_contents($path, '<?php ' . $source);
            $tokenizer = new PHPTokenizerInternal();
            $tokenizer->setSourceFile($path);
            $builder = new PHPBuilder();
            (new PHPParserGeneric($tokenizer, $builder, new MemoryCacheDriver()))->parse();

            return $builder->getNamespaces();
        } catch (Exception $exception) {
            throw new RuntimeException('Cannot parse the PHP fixture.', previous: $exception);
        } finally {
            unlink($path);
        }
    }
}
