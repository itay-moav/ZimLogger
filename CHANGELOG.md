# Changelog

## 3.0.0

Needs PHP 8.5.14. Public functions were removed, so read [UPGRADE.md](UPGRADE.md) first.

### Added

- `ZimLogger\Severity`, an enum for the five levels.
- `aTextHandler`: a handler only implements `write()`.
- `logs()`, to ask if a level is logged before building an expensive message.
- Passwords, tokens and cookies are hidden in a full stack, always.
- The MIT license.
- A demo app, tests with 100% line coverage, and a benchmark. None of them is installed in your app.

### Changed

- PHPStan is no longer installed in the apps that use the library.
- The time is 24 hours.
- `File` and `ColoredFile` keep the file open: a line costs about a fifth of what it did in 2.0.1. They notice when it is renamed or deleted.
- Low-memory mode no longer builds the complete dump before cutting it.
- A verbosity outside 0 to 4 throws a `ValueError`.

### Fixed

- Entries of parallel processes were mixed.
- A process that ran past midnight kept writing to the file of yesterday.
- A log that could not be written, or an input that cannot be turned into text, threw into the app.
- A subscriber that threw lost the message, and one that logged a full stack looped forever.
- Logging before a logger was set threw an `Error`, and a second `include_shortcuts()` ended the process.
- `ColoredFile` printed the message in place of the severity, and no signature. `ColoredStdout` dropped the full stack.
- `FilePerSession` had the real session id in the file name, and took it before the session started.

### Removed

- `factory2()`, `debug()`, `dbgd()`, `dbgnd()`, `dbgrd()`, `MainZim::globalLoggerUseLowMemoryFootprint()`, `MainZim::full_stack_subscribe_to_default()` and the `VERBOSITY_LVL_*` constants.
