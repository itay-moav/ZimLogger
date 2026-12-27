# ZimLogger

A small logger for PHP with 5 levels, 7 handlers and no dependencies. Adding your own handler takes one method.

It needs PHP 8.5.14 or later. Coming from an older version? Read [UPGRADE.md](UPGRADE.md).

## Install

```bash
composer require director-moav/zimlogger
```

## Use

```php
use ZimLogger\MainZim;

//once, where your app starts
MainZim::include_shortcuts();
MainZim::setGlobalLogger('my_app_','File',4,'/var/log/my_app/');

//everywhere else
dbg($anything);                 //a string, an array, an object, an exception ...
dbgn('a title');
dbgr('a title',$anything);
info('user logged in');
warning('almost out of disk');
error($exception,true);         //true adds the full stack, see below
fatal('the database is gone',true);
```

This writes to `/var/log/my_app/my_app_12_27_2026.log`, one line per entry:

```text
[severity][HH:MM:SS] [signature] message
```

| Argument of `setGlobalLogger()` | |
|---|---|
| `$log_name` | Part of the file name |
| `$handler` | A short name from the table below, or the full class name of your own handler |
| `$verbosity` | A number from 0 to 4, or a `ZimLogger\Severity` |
| `$endpoint` | For the file handlers a prefix of the file name, so end a folder with a slash. Your own handler can use it for a DSN |
| `$use_low_memory_footprint` | Describe big values in up to 1000 characters instead of dumping them |

`MainZim::factory()` takes the same arguments and returns a logger without making it the global one. Until a global logger is set, the shortcuts write warnings, errors and fatals to stderr.

A working example, in the terminal and in the browser, is in [demo](https://github.com/itay-moav/ZimLogger/tree/master/demo).

## Levels

| Number | `Severity` | Logged when the verbosity is |
|---|---|---|
| 0 | `Fatal` | 0 or more |
| 1 | `Error` | 1 or more |
| 2 | `Warning` | 2 or more |
| 3 | `Info` | 3 or more |
| 4 | `Debug` | 4 |

If a message is expensive to build, ask first: `if($logger->logs(Severity::Debug)){ ... }`.

## Handlers

| Name | Writes |
|---|---|
| `File` | One file per day |
| `ColoredFile` | The same with colors for a terminal, also for SQL keywords in debug entries |
| `FilePerSession` | One file per day and PHP session. The file name has a hash of the session id |
| `Stdio` | The message only, to the standard output |
| `ColoredStdout` | The severity and the message, one color per level |
| `StdError` | The same line as `File`, to stderr |
| `Nan` | Nothing |

A handler that fails does not break your app. If a file cannot be written, the entry goes to the PHP error log, cut to 1000 characters.

## Full stack

`error($e,true)` also writes `$_SESSION`, `$_REQUEST` with the raw body, `$_SERVER`, and the data of your subscribers:

```php
MainZim::$GlobalLogger->full_stack_subscribe(fn()=>$my_db->getDebugData(),'my db');
```

To find all entries of one request, also over several loggers, give them the same signature: `$logger->setCallSignature($request_id);`.

### What is hidden

These values are written as `[REDACTED]`. There is no switch to turn it off.

- In the session, the request, a JSON body and `$_SERVER`: every value whose key looks like a password, token, cookie, secret, credential, DSN, or API, access or private key.
- In `$_REQUEST`: every value that is also a cookie.
- In the texts of `$_SERVER`: the same keys in a query string or an argument (`token=...`, `--password=...`), and the user and password of a URL (`mysql://user:password@host`).

A body that is not JSON, or is bigger than 64 KB, is not written, only its size.

### What is not hidden

- Secrets in the message itself: `error("login failed for $password")`, or an array that you log.
- Secrets inside an object, for example in the session.
- The data of your subscribers.
- A secret under a harmless key: `['note'=>'my password is ...']`, a URL in the session or the request, or `--password` and its value as two separate arguments.

On the command line `$_SERVER` has every environment variable of the process. Variables with a harmless name and a secret value are written.

## Your own handler

Extend `aTextHandler` and implement `write()`. It gets one complete entry as text:

```php
use ZimLogger\Handlers\aTextHandler;

class Syslog extends aTextHandler{

    #[\Override]
    protected function write(string $entry):void{
        syslog(LOG_INFO,$entry);
    }
}

MainZim::setGlobalLogger('my_app',Syslog::class,3);
```

| To change | Override |
|---|---|
| The text in front of the message | `prefix()` |
| The message | `text()` |
| The file name | `file_name()` of `File` |
| The whole format, for example JSON | `log()`, see [JsonLines](https://github.com/itay-moav/ZimLogger/blob/master/demo/src/JsonLines.php) |
| Something to prepare once | `init()`, it runs at the end of the constructor |

`$this->log_name`, `$this->verbosity` and `$this->endpoint` are readonly. Keep a value that you calculate in a property of your own.

## With TalisMS 5

TalisMS logs through its own interface. Put this adapter in your app:

```php
use Talis\commons\iLogger;
use ZimLogger\MainZim;

final class TalisZimLogger implements iLogger{

    public function debug(mixed $inp):void{
        MainZim::$GlobalLogger->debug($inp);
    }

    public function info(mixed $inp,bool $full_stack):void{
        MainZim::$GlobalLogger->info($inp,$full_stack);
    }

    public function warning(mixed $inp,bool $full_stack):void{
        MainZim::$GlobalLogger->warning($inp,$full_stack);
    }

    public function error(mixed $inp,bool $full_stack):void{
        MainZim::$GlobalLogger->error($inp,$full_stack);
    }

    public function fatal(mixed $inp,bool $full_stack):void{
        MainZim::$GlobalLogger->fatal($inp,$full_stack);
    }
}

\Talis\TalisMain::setLogger(new TalisZimLogger());
```

It reads `$GlobalLogger` on every call, so it follows when you replace the logger.

## Development

A full stack entry has your environment in it, so run everything with an empty one:

```bash
composer install
env -i PATH="$PATH" HOME="$HOME" vendor/bin/phpunit
env -i PATH="$PATH" HOME="$HOME" php -d memory_limit=1G vendor/bin/phpstan analyse
env -i PATH="$PATH" HOME="$HOME" php -d memory_limit=1G bench/bench.php [folder of another checkout]
composer demo
```

CI also checks that the tests run 100% of the lines. That needs the pcov or xdebug extension: `php -d pcov.directory=. vendor/bin/phpunit --coverage-text`.

## License

[MIT](LICENSE): use it and change it as you like, without any warranty or liability.
