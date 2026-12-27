# Demo: a coffee shop

A small app that shows how to use ZimLogger. It is not installed when ZimLogger is a dependency of your app.

```bash
composer install
composer demo                                    # in the terminal
php demo/run.php File                            # any other handler, files go to demo/logs
php demo/run.php 'ZimLogger\Demo\JsonLines'      # a handler of the demo itself
composer demo-web                                # http://127.0.0.1:8080
```

| File | Shows |
|---|---|
| `config.php` | Which values belong in the config file of an app |
| `run.php` | Start: shortcuts, global logger, call signature, subscriber. Also low-memory mode |
| `public/index.php` | The same in a web page, with a handler that the app creates itself |
| `src/CoffeeShop.php` | Logging with `dbgr()`, `info()`, `warning()` and `error()` with a full stack |
| `src/FakeDb.php` | An object that adds its state to a full stack entry |
| `src/InMemory.php` | Your own target: extend `aTextHandler`, implement `write()` |
| `src/JsonLines.php` | Your own format: extend `File`, override `log()` |
