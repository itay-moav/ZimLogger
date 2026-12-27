<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * RELAX!!! STD means STandarD error 
 */
class StdError extends aLogHandler{
    
    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
        
        $log = "[{$severity->value}][".date('h:i:s') . ']' . ($this->call_sig ? "[{$this->call_sig}]" : '') . $inp;
        file_put_contents( 'php://stderr',$log . PHP_EOL );
        if($full_stack_data){
                file_put_contents( 'php://stderr', '[FULL STACK]' . PHP_EOL . print_r($full_stack_data,true) . PHP_EOL);
        } // EOF if full stack
    }//EOF log()
}
