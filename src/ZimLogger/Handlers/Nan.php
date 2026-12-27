<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * Not a real logger -> this is a sink
 */
class Nan extends aLogHandler{

    #[\Override]
    public function logs(Severity $severity):bool{
        return false;
    }

    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
        //abba nagila
    }
}
