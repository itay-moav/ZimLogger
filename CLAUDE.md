# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

ZimLogger is a dependency-free PHP logging library (`director-moav/zimlogger`). It needs PHP 8.5.14 or later.

## Commands

A full stack entry contains the environment, so run tests, PHPStan and the benchmark with an empty one:

```bash
composer install
env -i PATH="$PATH" HOME="$HOME" vendor/bin/phpunit
env -i PATH="$PATH" HOME="$HOME" vendor/bin/phpunit --filter test_file_line_format    # a single test
env -i PATH="$PATH" HOME="$HOME" php -d memory_limit=1G vendor/bin/phpstan analyse
env -i PATH="$PATH" HOME="$HOME" php -d memory_limit=1G bench/bench.php [folder of another checkout]   # compare speed and memory between versions
composer demo        # terminal; `php demo/run.php File` picks a handler
composer demo-web    # http://127.0.0.1:8080
```

CI fails unless all of these hold:

- PHPUnit passes with **100% line coverage** of `src` and `demo/src`. Checking it needs pcov or xdebug: `php -d pcov.directory=. vendor/bin/phpunit --coverage-text`. Warnings, notices and deprecations also fail the run.
- PHPStan passes at level `max` over `src`, `tests`, `bench` and `demo`.
- `composer validate --no-check-publish` passes.

## Architecture

An entry flows through these layers:

1. `shortcuts.php`: global functions (`dbg`, `dbgn`, `dbgr`, `info`, `warning`, `error`, `fatal`) that call `MainZim::$GlobalLogger`. It is not autoloaded; `MainZim::include_shortcuts()` loads it and sets a `StdError` logger if there is none.
2. `MainZim`: static factory and holder of the global logger. Config files pass a handler as a string: a case-insensitive short name from `BUILT_IN`, or a full class name. A new built-in handler must be added to that map.
3. `Handlers/aLogHandler`: verbosity gate (`logs()`), input to text (including low-memory mode), collection and redaction of the full stack, and protection against nested logging. It knows nothing about output; it calls the abstract `log()`.
4. `Handlers/aTextHandler`: the only place that knows the text format. It builds an entry from `prefix()` + `text()` + full stack and passes it to the abstract `write()`.
5. Concrete handlers. `ColoredFile` and `FilePerSession` extend `File`, `ColoredStdout` extends `Stdio`, and each mostly overrides `prefix()`, `text()` or `file_name()`. `Nan` extends `aLogHandler` directly and returns false from `logs()`, so the text is never built.

A handler with a different format (JSON, for example) overrides `log()`; see `demo/src/JsonLines.php`.

## Constraints that are easy to break

- **Logging never breaks the app.** `process()` catches every `Throwable`, and `File` sends an entry it cannot write to the PHP error log. Misconfiguration in `factory()` does throw.
- **The line format is a contract with log shippers**: `[severity][HH:MM:SS] [signature] message`. Do not change it or renumber `Severity`.
- **One entry is one `write()` call, in append mode without `flock`.** This keeps entries of parallel processes whole without one process blocking another.
- **`File` keeps its stream open** and checks the name and inode for every entry, to handle midnight, renamed and deleted files.
- **Redaction has no off switch, on purpose.** It must never modify the live `$_SESSION`: copying an array shares its references, so `redact()` rebuilds value by value and returns null when there is nothing to hide. What is and is not hidden is documented in the README; keep the two in sync.
- **`open_entries` is a counter, not a flag**, because a fatal error skips `finally` and the shutdown function must still be able to log.
- **`debug()` is the hot path**: its gate is cached in `$debug_on`, so `logs(Severity::Debug)` is asked only once per logger.
- The constructor is `final` and its arguments are readonly (except the low-memory flag). Handlers prepare things in `init()`.

## Tests

- Never let the real environment reach a log: tests replace `$_SERVER` in `setUp()` and restore it in `tearDown()`.
- `SpyHandler` records what reaches `log()`. `FakeStream::replace_php()` stands in for `php://input` and `php://stderr`, and can simulate a full disk.

## Conventions

- Code style: `declare(strict_types=1)`, no space before `{` or after commas in argument lists, `#[\Override]` on every override, snake_case test names.
- `.gitattributes` lists what is not shipped to apps that install the library (`export-ignore`). Add new development-only files there.
- Changes that users see go in `CHANGELOG.md`, and breaking ones also in `UPGRADE.md`.
