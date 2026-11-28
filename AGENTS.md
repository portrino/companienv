# AGENTS.md

Companienv is a PHP library and CLI (`bin/companienv`) that fills `.env` files interactively from a `.env.dist` template.

## Commands

Run everything inside DDEV:

- `ddev composer ci`: all checks (composer normalize, php-cs-fixer dry-run, php lint, phpstan, behat)
- `ddev composer ci:static`: static checks only
- `ddev composer ci:test:behat`: Behat features (`features/`, context in `features/bootstrap/FeatureContext.php`)
- `ddev exec .build/bin/phpspec run`: phpspec specs (`spec/`). Neither a composer script nor CI runs these, so run them yourself.
- `ddev composer fix:php:cs`: apply php-cs-fixer (TYPO3 coding standards, config in `build/php-cs-fixer.php`)

Composer puts its folders under `.build/` (`.build/vendor`, `.build/bin`), not under `vendor/`. The phpstan config is in `build/phpstan.neon` (level 8 plus the strict, deprecation, disallowed-calls and type-coverage rules) and covers `src`, `spec` and `tests`.

## Gotchas

- Behat uses the real filesystem in the repo root and deletes `.env` and `.env.dist` there before each scenario. Never keep a real `.env` in the project root.
- Supported versions: PHP 8.3–8.5 and Symfony 7.4 or 8.x. CI tests only PHP 8.3 and 8.4, because phpspec doesn't support PHP 8.5 yet.
- Read `.env` values only with `symfony/dotenv` (`Dotenv::parse()`); never add a custom value parser. `DotEnv\Lexer` only splits a file into entries (by asking symfony/dotenv where an entry ends), and `DotEnv\Writer` changes just the one entry and verifies the result with symfony/dotenv before anything is written.
- Autoloading is PSR-0 (`Companienv\` maps to `src/`, and the test helpers map to `tests/`).

## Testing

- When you add new logic, add phpspec specs in `spec/Companienv/...`, mirroring `src/`. Add Behat scenarios for user-facing CLI behaviour.

## Git conventions

- Branches are named `feature/<topic>`. Open PRs against `master`.
- Commit subjects use TYPO3-style prefixes: `[FEATURE]`, `[TASK]`, `[BUGFIX]`, `[CLEANUP]`, `[DOC]`. Mark breaking changes with `[!!!]`, e.g. `[!!!][TASK] ...`. You can combine several prefixed items in one message.
