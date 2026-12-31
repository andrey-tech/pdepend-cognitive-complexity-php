# Cognitive Complexity for PHP Depend

![PDepend Cognitive Complexity logo](./assets/pdepend-cognitive-complexity-logo.png)

[![Latest stable version](https://img.shields.io/packagist/v/andrey-tech/pdepend-cognitive-complexity-php.svg)](https://packagist.org/packages/andrey-tech/pdepend-cognitive-complexity-php)
[![Total downloads](https://img.shields.io/packagist/dt/andrey-tech/pdepend-cognitive-complexity-php.svg)](https://packagist.org/packages/andrey-tech/pdepend-cognitive-complexity-php)
[![PHP ^8.1](https://img.shields.io/badge/PHP-%5E8.1-777BB4.svg)](composer.json)
[![PDepend ^3.1](https://img.shields.io/badge/PDepend-%5E3.1-5555AA.svg)](composer.json)
[![MIT license](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

[![Tests](https://github.com/andrey-tech/pdepend-cognitive-complexity-php/actions/workflows/tests.yml/badge.svg)](https://github.com/andrey-tech/pdepend-cognitive-complexity-php/actions/workflows/tests.yml)
[![Line coverage](https://img.shields.io/endpoint?url=https://raw.githubusercontent.com/andrey-tech/pdepend-cognitive-complexity-php/badges/coverage.json)](https://github.com/andrey-tech/pdepend-cognitive-complexity-php/actions/workflows/tests.yml)
[![Mutation score indicator (MSI)](https://img.shields.io/endpoint?url=https://raw.githubusercontent.com/andrey-tech/pdepend-cognitive-complexity-php/badges/msi.json)](https://github.com/andrey-tech/pdepend-cognitive-complexity-php/actions/workflows/tests.yml)
[![PHPStan level 9](https://img.shields.io/badge/PHPStan-level%209-brightgreen.svg)](https://github.com/andrey-tech/pdepend-cognitive-complexity-php/blob/HEAD/phpstan.neon.dist)
[![Psalm level 1](https://img.shields.io/badge/Psalm-level%201-brightgreen.svg)](https://github.com/andrey-tech/pdepend-cognitive-complexity-php/blob/HEAD/psalm.xml.dist)

`andrey-tech/pdepend-cognitive-complexity-php` is an extension for [PHP Depend (PDepend)](https://github.com/pdepend/pdepend).
It calculates Cognitive Complexity for PHP functions and methods and adds the scores to PDepend's
standard `--summary-xml` report as `cogc` attributes.

It requires 64-bit PHP `^8.1` and PDepend `^3.1`.
The scoring rules are based on [Appendix B of SonarSource's Cognitive Complexity specification, version 1.7](https://www.sonarsource.com/docs/CognitiveComplexity.pdf#page=16).

## Table of Contents

- [Installation](#installation)
- [Configuration](#configuration)
- [Generate the Report](#generate-the-report)
- [Read the Report](#read-the-report)
- [PHP Scoring Rules and Limitations](#php-scoring-rules-and-limitations)
- [Authors and Maintainers](#authors-and-maintainers)
- [License](#license)

## Installation

```sh
composer require --dev andrey-tech/pdepend-cognitive-complexity-php
```

## Configuration

If your project has no `pdepend.yml`, copy the [example configuration](pdepend.yml) to the project root.

```sh
cp vendor/andrey-tech/pdepend-cognitive-complexity-php/pdepend.yml .
```

If you already have a configuration file, add `cognitive_complexity` under `pdepend.extensions`.

```yaml
pdepend:
  extensions:
    cognitive_complexity:
      class: AndreyTech\Pdepend\CognitiveComplexity\Extension
```

The [service configuration](src/services.yml) registers a decorator for `pdepend.analyzer_factory`.
The [factory](src/Factory.php) delegates to the previous factory in the chain.
If the requested reports include `PDepend\Report\Summary\Xml`, the factory adds a single instance of the analyzer.
PDepend's standard XML generator writes the report.
Other plugins can decorate the same factory as long as each uses a distinct metric key.

## Generate the Report

Run PDepend from the directory containing `pdepend.yml`. Replace `src` with the directory you want to analyze.

```sh
vendor/bin/pdepend --summary-xml=./summary.xml src
```

To specify the configuration file explicitly, use an absolute path.
PDepend 3.1.0 may resolve relative paths against its own resources directory.

```sh
vendor/bin/pdepend --configuration="$PWD/pdepend.yml" --summary-xml=./summary.xml src
```

## Read the Report

The following method scores **4 points**. The `foreach` loop adds 1 point, the nested `if` adds 2,
and the entire chain of `&&` operators adds 1.

```php
public function countActive(array $rows): int
{
    $count = 0;

    foreach ($rows as $row) {
        if ($row->active && $row->visible && $row->available) {
            ++$count;
        }
    }

    return $count;
}
```

Use the XPath expression `//method[@name="countActive"]/@cogc` to read this score from the XML report.
A function or method that simply returns a value, such as `return 42;`, scores 0.

| XML element | Meaning of `cogc` |
| --- | --- |
| `method`, `function` | Complexity of the body, including nesting and recursion |
| `class`, `trait` | Sum of the scores of the methods declared in the type |
| `package` | Sum of the scores of the types and top-level functions in the namespace |
| `metrics` | Sum of all namespace scores |

Use `/metrics/@cogc` to read the project total. A nested named function may also have its own XML entry.
The namespace total counts its complexity only once, as part of the enclosing function or method.

## PHP Scoring Rules and Limitations

- Each `if`, loop, `catch`, `switch`, `match`, and ternary expression adds 1 point plus the current nesting depth.
  Each `else`, `elseif`, and `else if` adds 1 point. Individual `switch` cases and `match` arms add no points of their own.
- The shorthand ternary operator `?:` counts as a ternary expression. The constructs `??`, `?->`, `try`, `finally`,
  `return`, and `throw` add no points on their own. Nested functions, methods, closures, and arrow functions
  increase the nesting depth of their bodies.
- A sequence of identical logical operators adds 1 point. Changing the operator starts a new sequence.
  The plugin groups `&&` with `and` and `||` with `or`. The `xor` operator forms a separate group.
- Each `goto` adds 1 point. A `break` or `continue` adds 1 point only if it specifies a level explicitly.
- Each function or method involved in direct or mutual recursion adds 1 point, regardless of the number of calls.
  The plugin builds a call graph from the files under analysis. It uses PDepend's syntax tree to resolve calls
  to named functions and methods called through `$this`, `self`, `static`, or an explicit class name.
  It resolves `static` to the current type. Dynamic dispatch, unknown receivers, and calls inside deferred
  closures can hide cycles.
- The plugin analyzes only the functions and methods that PDepend exposes. It skips top-level script code.
  Scores may differ from those of a particular SonarPHP version because of how the plugin handles `match`,
  groups logical operators, and resolves calls.

## Authors and Maintainers

[andrey-tech](https://github.com/andrey-tech) is the author and maintainer of this extension.

## License

This package is available under the [MIT license](LICENSE).
