<?php
declare(strict_types=1);
/**
 * The demo in a terminal: php demo/run.php [handler]
 * For example: ColoredStdout, Stdio, StdError, File, ColoredFile, Nan, or 'ZimLogger\Demo\JsonLines'
 */
require __DIR__ . '/../vendor/autoload.php';

use ZimLogger\Demo\{CoffeeShop,FakeDb};
use ZimLogger\MainZim;

/** @var array{log_name:string,handler:string,verbosity:int,endpoint:string,low_memory:bool} $config */
$config  = require __DIR__ . '/config.php';
/** @var list<string> $argv */
$handler = $argv[1] ?? $config['handler'];

if(!is_dir($config['endpoint'])){
    mkdir($config['endpoint']);
}

//1. Once, where your app starts
MainZim::include_shortcuts();
$logger = MainZim::setGlobalLogger($config['log_name'],$handler,$config['verbosity'],$config['endpoint'],$config['low_memory']);
$logger->setCallSignature(bin2hex(random_bytes(4)));//the same in every entry of this run

$db = new FakeDb(['latte'=>5,'espresso'=>20]);
$logger->full_stack_subscribe($db->debug_data(...),'db');

//A full stack prints $_SERVER, in a terminal that is every variable of your shell. The demo shows only these
$_SERVER  = ['REQUEST_URI'=>'/order?drink=tea&token=never-in-the-log','HTTP_COOKIE'=>'never-in-the-log'];
$_SESSION = ['user'=>['name'=>'dana','access_token'=>'never-in-the-log']];

//2. Everywhere else
$shop = new CoffeeShop($db);
$shop->order('espresso',2);
$shop->order('latte',3);
$shop->order('latte',9);
$shop->order('tea',1);

//3. A big value in low-memory mode
$logger->setUseLowMemoryFootprint(true);
dbgr('100,000 numbers, described and not dumped',range(1,100_000));

fwrite(STDERR,PHP_EOL . "Handler: {$handler}. The file handlers write to {$config['endpoint']}" . PHP_EOL);
