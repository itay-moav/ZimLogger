# 1.x or 2.x to 3.0.0

Go directly to 3.0.0, there is no version in between.

## Before you start

- **Every server needs PHP 8.5.14 or later.** Composer writes this into `vendor/composer/platform_check.php`. A server with PHP 8.5.13 fails on **every request**, not only when it logs. An app that cannot run it stays on its old version.
- TalisMS 3 works only with ZimLogger 1, so upgrade TalisMS first. The README has an adapter for TalisMS 5.
- PHPStan is no longer installed by this library. If your app used it that way, add it to your own `require-dev`.

## Replace the names

Commit your work first. This script changes the names in all PHP files of a git repository:

```bash
S='(self|\\?ZimLogger\\(Streams|Handlers)\\[A-Za-z]+)::VERBOSITY_LVL_'
git grep -lE 'ZimLogger' -- '*.php' | xargs sed -E -i.bak \
  -e "s/${S}FATAL/\\\\ZimLogger\\\\Severity::Fatal/g" \
  -e "s/${S}ERROR/\\\\ZimLogger\\\\Severity::Error/g" \
  -e "s/${S}WARNING/\\\\ZimLogger\\\\Severity::Warning/g" \
  -e "s/${S}INFO/\\\\ZimLogger\\\\Severity::Info/g" \
  -e "s/${S}DEBUG/\\\\ZimLogger\\\\Severity::Debug/g" \
  -e 's/ZimLogger\\Streams\\aLogStream/ZimLogger\\Handlers\\aLogHandler/g' \
  -e 's/ZimLogger\\Streams\\/ZimLogger\\Handlers\\/g' \
  -e 's/MainZim::\$CurrentLogger/MainZim::$GlobalLogger/g' \
  -e 's/MainZim::factory2\(/MainZim::factory(/g'
find . -name '*.php.bak' -not -path './vendor/*' -delete
```

The last line deletes every `*.php.bak` outside `vendor`, also those that were there before.

Then search for what the script does not change:

```bash
git grep -nE '\b(debug|dbgd|dbgnd|dbgrd)\(|LoggerUseLowMemoryFootprint|full_stack_subscribe_to_default|VERBOSITY_LVL_|verbosity_level|aLogStream|target_stream' -- '*.php'
git grep -nE '(severity|verbosity) *[<>]|[<>]=? *\\?(ZimLogger\\)?Severity::' -- '*.php'   # needs ->value on both sides
git grep -nE 'setGlobalLogger\(|MainZim::factory\(' -- '*.php'   # is the verbosity from 0 to 4?
```

## Functions that were removed

| Before | 3.0.0 |
|---|---|
| `MainZim::factory2()` | `MainZim::factory()` |
| `debug($x)` | `dbg($x)` |
| `dbgd($x)`, `dbgnd($t)`, `dbgrd($t,$x)` | `dbg($x); die;`, `dbgn($t); die;`, `dbgr($t,$x); die;` |
| `MainZim::globalLoggerUseLowMemoryFootprint()`, `currentLoggerUseLowMemoryFootprint()` (1.x) | `MainZim::$GlobalLogger->setUseLowMemoryFootprint(true)` |
| `MainZim::full_stack_subscribe_to_default($f,$label)` | `MainZim::$GlobalLogger->full_stack_subscribe($f,$label)` |
| `aLogHandler::VERBOSITY_LVL_*` | `\ZimLogger\Severity::Fatal`, `Error`, `Warning`, `Info`, `Debug` |

## Config files

Nothing changes: the verbosity is a number and the handler a short name or a class name. But both are checked now.

- A verbosity outside 0 to 4 throws a `ValueError`. Before, 30 was accepted.
- A name that is not a handler throws an `InvalidArgumentException`. Write the class name of your own handler in full, with its namespace.

## Your own handlers

| Before | 3.0.0 |
|---|---|
| `ZimLogger\Streams\` (1.x) | `ZimLogger\Handlers\` |
| `aLogStream` (1.x) | `aLogHandler` |
| `MainZim::$CurrentLogger` (1.x) | `MainZim::$GlobalLogger` |
| `$this->target_stream` (1.x) | `$this->endpoint` |
| `init()` returns the logger (1.x) | `init()` returns `void` |
| `aLogHandler::VERBOSITY_LVL_ERROR` | `\ZimLogger\Severity::Error` |
| `$this->verbosity_level`, a number | `$this->verbosity`, a `Severity`. The number is `$this->verbosity->value` |
| `log(string $inp,int $severity,array $full_stack_data=[])` | `log(string $inp,Severity $severity,array $full_stack_data)`. **`"[{$severity}]"` is now a fatal error**, write `"[{$severity->value}]"` |
| `$severity < self::VERBOSITY_LVL_INFO` | `$severity->value < \ZimLogger\Severity::Info->value`. **Without `->value` it is always false, without an error** |
| `new File('app_',4,...)` | `new File('app_',\ZimLogger\Severity::Debug,...)`. Only `factory()` and `setGlobalLogger()` take a number |
| A map with the levels as array keys | An enum cannot be an array key, use `match` |
| `init()` changes `$this->log_name` or `$this->endpoint` | They are readonly. Override `File::file_name()`, or use a property of your own |
| `$this->log_name` in a subclass of `File` is the complete path | Only the log name. The path is `$this->file_name()` |
| `tlog()`, `get_full_stack_subscribers_data()`, `$this->full_stack_subscribers` | Removed. An old override of them is never called, without an error |
| Overriding `setCallSignature()` or `full_stack_subscribe()` | They are final |
| `log()` opens, formats and writes | Extend `aTextHandler` and implement only `write()` |

## The output

The first line of a `File` entry keeps its format. These things look different:

| Before | 3.0.0 |
|---|---|
| 12-hour time | 24-hour time |
| Passwords, tokens and cookies in a full stack | `[REDACTED]`, see the README for what this covers |
| A raw body that is not JSON, or is bigger than 64 KB, in a full stack | Only its size. The fields of a POST form are in `request` |
| `null` is logged as `NULL` (1.x) | `[NULL input]` |
| `StdError` prints the signature only if there is one | Always, the same line as `File` |
| A line of `=` around `FULL STACK` in `Stdio`, a space after `[FULL STACK]` in `File` | `[FULL STACK]` in every text handler |
| `ColoredFile` turns tabs into spaces, and an empty error into `INP IS EMPTY?` | It logs them as they are |
| Low-memory mode writes the start of a `print_r()` | `ARRAY(3){key=>value, ...}` |
| `FilePerSession` files start with the session id | With a hash of it, or `nosession` |
| A log that cannot be written throws | The entry goes to the PHP error log |
