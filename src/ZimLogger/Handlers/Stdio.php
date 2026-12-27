<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

class Stdio extends aLogHandler{
    
    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
		echo $inp . "\n";
		if($full_stack_data){
		    echo "=============================== FULL STACK ======================================\n";
		    print_r($full_stack_data);
		}
		
	}
}