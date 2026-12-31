# Cognitive Complexity for PDepend

[![Tests](https://github.com/andrey-tech/pdepend-cognitive-complexity/actions/workflows/tests.yml/badge.svg)](https://github.com/andrey-tech/pdepend-cognitive-complexity/actions/workflows/tests.yml)
[![Latest stable version](https://img.shields.io/packagist/v/andrey-tech/pdepend-cognitive-complexity.svg)](https://packagist.org/packages/andrey-tech/pdepend-cognitive-complexity)
[![PHP ^8.1](https://img.shields.io/badge/PHP-%5E8.1-777BB4.svg)](composer.json)
[![MIT license](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

`andrey-tech/pdepend-cognitive-complexity` adds a `cogc` attribute to PDepend's standard `--summary-xml` report.
It requires 64-bit PHP `^8.1` and PDepend `^3.1`. The scoring rules are based on
[Appendix B of SonarSource's Cognitive Complexity specification, version 1.7](https://www.sonarsource.com/docs/CognitiveComplexity.pdf#page=16).

## Installation

Once a stable release is available on Packagist, install it from your project root.

```sh
composer require --dev andrey-tech/pdepend-cognitive-complexity
```

For an unreleased checkout, follow the [local installation instructions](#install-a-local-checkout).

## Configuration

If your project has no `pdepend.yml`, copy the [example configuration](pdepend.yml) to the project root.

```sh
cp vendor/andrey-tech/pdepend-cognitive-complexity/pdepend.yml .
```

If you already have a configuration file, add `cognitive_complexity` under `pdepend.extensions`.

```yaml
pdepend:
  extensions:
    cognitive_complexity:
      class: AndreyTech\Pdepend\CognitiveComplexity\Extension
```

The [service configuration](src/services.yml) registers a decorator for `pdepend.analyzer_factory`.
The [factory](src/Factory.php) delegates to the previous factory in the chain. If the requested reports
include `PDepend\Report\Summary\Xml`, the factory adds a single instance of the analyzer.
PDepend's standard XML generator writes the report.
Other plugins can decorate the same factory as long as each uses a distinct metric key.

## Generate the report

Run PDepend from the directory containing `pdepend.yml`. Replace `src` with the directory you want to analyze.

```sh
mkdir -p var
vendor/bin/pdepend --summary-xml=var/summary.xml src
```

To specify the configuration file explicitly, use an absolute path.
PDepend 3.1.0 may resolve relative paths against its own resources directory.

```sh
mkdir -p var
vendor/bin/pdepend --configuration="$PWD/pdepend.yml" --summary-xml=var/summary.xml src
```

## Read the report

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

## PHP scoring rules and limitations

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

## Development and testing

From the plugin repository root, install the dependencies and analyze the plugin itself.

```sh
composer install
composer summary
```

`composer summary` creates `var/` if needed, analyzes `src/`, and writes the report to `var/summary.xml`.

Install dependencies separately for each PHP version. If you switch PHP versions in the same working directory,
run `composer update` to resolve compatible package versions.

```sh
composer check
composer psalm
composer coverage
composer mutation
```

- `composer check` runs `composer validate --strict`, PHP_CodeSniffer, PHPStan, PHPMD, and both PHPUnit suites.
- `composer test` runs only PHPUnit. To run a single suite, use `vendor/bin/phpunit --testsuite=unit` or
  `vendor/bin/phpunit --testsuite=integration`.
- `composer psalm` installs Psalm 7 separately in `tools/psalm` and checks `src/` and `tests/` at level 1.
  Run it on PHP 8.5, as in CI. Its dependencies and lock file are separate from the plugin's.
- `composer coverage` measures line, branch, and path coverage for the unit tests. Open the HTML report
  at `var/tests/coverage/index.html`.
- `composer mutation` installs Infection separately in `tools/infection`, runs the unit tests against mutations
  in `src/`, and writes the results to `var/infection.json`.

Coverage and mutation testing require Xdebug. The current version of Infection requires PHP 8.3 or later.
On PHP 8.1 and 8.2, use `composer check` and `composer summary` to verify the plugin.

### Install a local checkout

From the consuming project's root, register the plugin as a Composer path repository.
Replace `/absolute/path/to/plugin` with the checkout path as seen by Composer.

```sh
composer config repositories.cogc path /absolute/path/to/plugin
composer require --dev 'andrey-tech/pdepend-cognitive-complexity:@dev'
```

Then [configure PDepend](#configuration) in the consuming project.

### Static analysis

Composer installs PHP_CodeSniffer, PHPStan, and PHPMD as development dependencies.
Run each check separately from the project root.

```sh
composer phpcs
composer phpstan
composer phpmd
```

PHP_CodeSniffer and PHPStan check `src/` and `tests/` and target PHP 8.1. PHPMD checks `src/` only.

- PHP_CodeSniffer uses `phpcs.xml.dist` to check PSR-12 and additional rules from the Generic, Squiz,
  and Slevomat standards. It requires classes to be `final` or `abstract`.
- PHPStan uses `phpstan.neon.dist` to run level 9 with strict rules, PHPUnit support, and checks for
  missing or overly broad `@throws` declarations.
- PHPMD uses `phpmd.yml.dist`. Its `UnusedFormalParameter` rule allows unused parameters named `$analyzer`
  because `Progress::startAnalyzer()` must accept this parameter to implement the PDepend interface.

### GitHub Actions

The [Tests workflow](https://github.com/andrey-tech/pdepend-cognitive-complexity/actions/workflows/tests.yml)
runs on every push and pull request. You can also start it manually from the Actions tab.
Each job installs dependencies and runs `composer check` for one PHP version from 8.1 through 8.5.

The PHP 8.5 job also runs `composer coverage`, `composer psalm`, and `composer mutation`. It requires
100% line and branch coverage, a 100% mutation score indicator (MSI), and a 100% covered MSI.
It reports path coverage without enforcing a minimum. The `quality-php-8.5` artifact contains
the PHPUnit and Infection reports and is available for seven days.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for release notes.

## License

This package is available under the [MIT license](LICENSE).
