<?php
declare(strict_types=1);

use ZimLogger\{MainZim,Severity};

function dbg(mixed $var):void{
    MainZim::$GlobalLogger->debug($var);
}

/**
 * A title line. The text is built only if debug is on.
 */
function dbgn(\Stringable|string|int|float|bool|null $title):void{
    $logger = MainZim::$GlobalLogger;
    if($logger->logs(Severity::Debug)){
        $logger->debug('===================' . $title . '===================');
    }
}

/**
 * A title line and then a value.
 */
function dbgr(\Stringable|string|int|float|bool|null $title,mixed $var):void{
    if(MainZim::$GlobalLogger->logs(Severity::Debug)){
        dbgn($title);
        dbg($var);
    }
}

function info(mixed $inp,bool $full_stack=false):void{
    MainZim::$GlobalLogger->info($inp,$full_stack);
}

function warning(mixed $inp,bool $full_stack=false):void{
    MainZim::$GlobalLogger->warning($inp,$full_stack);
}

function error(mixed $inp,bool $full_stack=false):void{
    MainZim::$GlobalLogger->error($inp,$full_stack);
}

function fatal(mixed $inp,bool $full_stack=false):void{
    MainZim::$GlobalLogger->fatal($inp,$full_stack);
}
