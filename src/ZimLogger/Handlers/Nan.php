<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * Not a real logger -> this is a sink
 * 
 * @author itaymoav
 */
class Nan extends aLogHandler{
    	
    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
        //abba nagila
	}
}