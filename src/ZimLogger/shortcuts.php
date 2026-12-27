<?php
declare(strict_types=1);

function dbg(mixed $var):void{
    \ZimLogger\MainZim::$GlobalLogger->debug($var);
}

function dbgd(mixed $var):never{
    dbg($var);
    die;
}

function dbgn(\Stringable|string|int|float|bool|null $title):void{
    dbg('===================' . $title . '===================');
}

function dbgnd(\Stringable|string|int|float|bool|null $title):never{
    dbgn($title);
    die;
}

function dbgr(\Stringable|string|int|float|bool|null $title,mixed $var):void{
    dbgn($title);
    dbg($var);
}

function dbgrd(\Stringable|string|int|float|bool|null $title,mixed $var):never{
    dbgr($title,$var);
    die;
}

function debug(mixed $inp):void {
    \ZimLogger\MainZim::$GlobalLogger->debug($inp);
}

function info(mixed $inp,bool $full_stack=false):void {
    \ZimLogger\MainZim::$GlobalLogger->info($inp, $full_stack);
}

function warning(mixed $inp,bool $full_stack=false):void {
    \ZimLogger\MainZim::$GlobalLogger->warning($inp, $full_stack);
}

function error(mixed $inp,bool $full_stack=false):void{
    \ZimLogger\MainZim::$GlobalLogger->error($inp, $full_stack);
}

function fatal(mixed $inp,bool $full_stack=false):void{
    \ZimLogger\MainZim::$GlobalLogger->fatal($inp, $full_stack);
}
