<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

class ColoredStdout extends aLogHandler{
   
    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
	    $color = match($severity){
	        Severity::Debug   => "\033[0;39m",//terminal default
	        Severity::Info    => "\033[1;35m",//light purple
	        Severity::Warning => "\033[1;33m",//yellow
	        Severity::Error   => "\033[1;31m",//light red
	        Severity::Fatal   => "\033[0;31m" //red
	    };
	    echo "{$color}[{$severity->value}] {$inp}\n","\033[0;39m";
	}
	
}
