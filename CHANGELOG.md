# Changelog

All notable changes to this project are documented in this file. The format is
based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this
project adheres to [Semantic Versioning](https://semver.org/).

## [5.0.0] - 2026-11-28

### Breaking changes

- The `Companienv\DotEnvEditor` classes (a local copy of
  `jackiedo/dotenv-editor`) have been removed. Values are read with
  `symfony/dotenv` only.
- `Companienv\IO\Interaction` has the new methods `askHidden()`,
  `askWithSuggestions()`, `askNumber()`, `section()`, `table()` and `spin()`;
  `askConfirmation()` got a `$default` and `ask()` a `$validator` parameter.
  Custom implementations have to add them.
- Properties of e.g. `Companion`, `Variable`, `Block` and `Attribute` are
  readonly now.
- Existing lines of the `.env` file are no longer reformatted (see "Changed").
- Secrets are only asked hidden if they are marked with the new `secret`
  extension; there is no detection by name.

### Added

- `secret` extension: `#+secret(VAR ...)` asks without echoing the input and
  twice for a new value; a current value is only shown as `(****)`.
- `choice` extension: `#+choice(VAR):(value1 value2 ...)` suggests values, any
  other value can be entered as well.
- `number` extension: `#+number(VAR):(min max)` asks whole numbers within an
  optional range.
- `boolean` extension: `#+boolean(VAR)` asks yes/no and keeps the notation of
  the default (`true`/`false`, `1`/`0`, `yes`/`no`, `on`/`off`).
- In a terminal the questions are rendered with `laravel/prompts`; without a
  terminal (piped input, CI) and on Windows without WSL plain `symfony/console`
  questions are used.
- The progress is shown in front of each block title, e.g. `[2/5] Database`, a
  spinner while keys or certificates are generated, and a summary of the
  written values (secrets masked) at the end.
- Invalid `number` and `boolean` defaults in the `.env.dist` file are reported
  before anything is asked.

### Changed

- Only the entry of the variable being set is changed or appended; all other
  lines of the `.env` file are kept byte for byte, and the result is verified
  with `symfony/dotenv` before it is written.
- Values with special characters are written in single quotes (`'it'"'"'s'` for
  a single quote), so they are stored exactly as entered.
- Multiline values are supported in the `.env` and `.env.dist` files.
- The questions of the `rsa-pair` and `ssl-certificate` extensions are shorter,
  the RSA pass phrase is asked hidden.

### Fixed

- Values containing `#`, quotes, backslashes (e.g. PHP namespaces, regexes) or
  `="` were broken when the `.env` file was rewritten.
- `ssl-certificate` did not generate any certificate, and ignored the default
  domain name.
- `file-to-propagate` aborted the wizard on a path that does not exist instead
  of asking again.
- Attributes with several mappings, e.g. `#+only-if(FOO):(BAR=true BAZ=true)`,
  only kept the last one.
- An entry of `companienv-parameters` without `file` or `dist-file` caused a
  `TypeError` instead of using the default.

### Development

- PHPUnit replaces phpspec, PHP 8.5 runs in CI again.
- Added rector, composer-dependency-analyser, `composer audit`, jsonlint, sloppy
  and Behat code coverage merged with the PHPUnit coverage
  (`composer ci:test:coverage`).

[5.0.0]: https://github.com/portrino/companienv/compare/4.1.1...5.0.0
