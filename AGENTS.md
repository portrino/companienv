# AGENTS.md

Companienv is a PHP library and CLI (`bin/companienv`) that fills `.env` files
interactively from a `.env.dist` template.

## Commands

Run everything inside DDEV:

- `ddev composer ci`: all checks (composer normalize, php-cs-fixer dry-run, php
  lint, phpstan, phpunit, behat)
- `ddev composer ci:static`: static checks only
- `ddev composer ci:test:behat`: Behat features (`features/`, context in
  `features/bootstrap/FeatureContext.php`)
- `ddev composer ci:test:unit`: PHPUnit tests (`tests/`, config in
  `build/phpunit.xml`); single test:
  `ddev exec .build/bin/phpunit -c build/phpunit.xml --filter WriterTest`
- `ddev composer fix:php:cs`: apply php-cs-fixer (TYPO3 coding standards, config
  in `build/php-cs-fixer.php`)

Composer puts its folders under `.build/` (`.build/vendor`, `.build/bin`), not
under `vendor/`. The phpstan config is in `build/phpstan.neon` (level 8 plus the
strict, deprecation, disallowed-calls and type-coverage rules) and covers `src`
and `tests`.

## Gotchas

- Behat uses the real filesystem in the repo root and deletes `.env` and
  `.env.dist` there before each scenario. Never keep a real `.env` in the
  project root.
- Supported versions: PHP 8.3–8.5 and Symfony 7.4 or 8.x, all three PHP versions
  run in CI. Check another version locally with e.g.
  `ddev exec php8.5 .build/bin/phpunit -c build/phpunit.xml` (the container has
  php8.3–php8.5).
- Read `.env` values only with `symfony/dotenv` (`Dotenv::parse()`); never add a
  custom value parser. `DotEnv\Lexer` only splits a file into entries (by asking
  symfony/dotenv where an entry ends), and `DotEnv\Writer` changes just the one
  entry and verifies the result with symfony/dotenv before anything is written.
- Autoloading is PSR-0 (`Companienv\` maps to `src/` and, for tests and test
  helpers, to `tests/`).

## Testing

- Unit-test new logic with PHPUnit in `tests/Companienv/...` (mirroring `src/`,
  class names ending in `Test`). Add Behat scenarios for user-facing wizard
  behaviour.

## Git conventions

- Branches are named `feature/<topic>`. Open PRs against `master`.
- Commit subjects use TYPO3-style prefixes: `[FEATURE]`, `[TASK]`, `[BUGFIX]`,
  `[CLEANUP]`, `[DOC]`. Mark breaking changes with `[!!!]`, e.g.
  `[!!!][TASK] ...`. You can combine several prefixed items in one message.
