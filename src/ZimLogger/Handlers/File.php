<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

class File extends aLogHandler{

    protected string $file_name = '';
    
    #[\Override]
    protected function init():void{
        $this->file_name = $this->endpoint . $this->log_name . date('m_d_Y') . '.log';
	}
	
    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
		$stream = fopen($this->file_name, 'a');
		if(!$stream){
		    throw new \Exception("Could not open [{$this->file_name}]");
		}
		fwrite($stream, "[{$severity->value}][".date('h:i:s')."] [{$this->call_sig}] ".$inp.PHP_EOL);
		if($full_stack_data){
		    fwrite($stream, "[FULL STACK] \n" . print_r($full_stack_data,true) . PHP_EOL);
		}
		fclose($stream);
	}
}
