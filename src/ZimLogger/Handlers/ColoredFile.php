<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

class ColoredFile extends aLogHandler{

    protected string $file_name = '';
    private const int VI_COLOR__RED   = 9,
            VI_COLOR__GREEN = 2,
            VI_COLOR__WHITE = 14,
            VI_COLOR__GRAY  = 7
    ;
    
    /**
     * @var list<string>
     */
    private const array SQL_KEYWORDS = [
                            '/INSERT INTO/', 
                            '/UPDATE/',
                            '/VALUES/',
                            '/UNION/',
                            '/SELECT/',
                            '/SQL_CALC_FOUND_ROWS/',
                            '/AND/',
                            '/FROM/',
                            '/OR\s/',
                            '/WHERE/',
                            '/LIMIT/',
                            '/OFFSET/',
                            '/JOIN/',
                            '/GROUP BY/',
                            '/LEFT/',
                            '/ON\s/',
                            '/\sAS\s/',
                            '/ IN /',
                            '/DISTINCT/',
                            '/ORDER BY/',
                            '/SET/',
                            '/ ASC/',
                            '/DUPLICATE KEY/',
                            '/BETWEEN/',
                            '/UNIX_TIMESTAMP/',
                            '/FROM_UNIXTIME/',
                            '/COUNT/',
                            '/ROUND/',
                            '/FOUND_ROWS/',
                            '/RAND/',
                            '/GROUP_CONCAT/',
                            '/CONCAT/',
                            '/NOW/',
                            '/TIME/'
        
    ];
    
    #[\Override]
    protected function init():void{
        $this->file_name = $this->endpoint . $this->log_name . date('m_d_Y') . '.log';
	}
	
    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
	    //TODO move to a formatter later.
	    $inp = str_replace("\t","    ",$inp);
	    if($severity === Severity::Debug){
	        $severity_out = self::colorize($inp,self::VI_COLOR__GREEN);
	        $inp = preg_replace(self::SQL_KEYWORDS,self::colorize("$0",self::VI_COLOR__WHITE),$inp) ?? $inp;
	    }else{
	        $severity_out = self::colorize($inp,self::VI_COLOR__RED);
	    }
	    	
	    if($severity->value < Severity::Info->value){
	        $inp = $inp?:' INP IS EMPTY? ';
	        $inp = self::colorize($inp,self::VI_COLOR__RED);
	    }
	    
		$stream = fopen($this->file_name, 'a');
		if(!$stream){
		    throw new \Exception("Could not open log file [{$this->file_name}]");
		}
		fwrite($stream, "[{$severity_out}][" . self::colorize(date('h:i:s'),self::VI_COLOR__GRAY) . "] " . $inp . PHP_EOL);
		
		if($full_stack_data){
		    fwrite($stream, "[FULL STACK] \n" . print_r($full_stack_data,true) . PHP_EOL);
		}
		fclose($stream);
	}
	
	static private function colorize(string $txt,int $color):string{
	    return "\033[38;5;{$color}m{$txt}\033[0m";
	}
}
