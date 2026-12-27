<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * @phpstan-type FullStack array{session:array<mixed>,request:array<mixed>,server:array<mixed>,subscribers:array<string,string>}
 */
abstract class aLogHandler{
	/**
	 * An array of callables. Each callable (by adding it to this array, the logger is subscribing to it)
	 * will be called for log call. 
	 * The use case is u can add a callable from your db client, redis client, solr client to printout current state of the object, for example.
	 * 
	 * @var array<string,\Closure():mixed>
	 */
	protected array $full_stack_subscribers = [];
	
    /**
     * Used to add some identifier to each log.
     * Usefull when u have different loggers that u want different 
     * messages to be linked
     * 
     * @var string
     */
    protected string $call_sig = '';
	
    /**
     * Used to add some identifier to each log.
     * Usefull when u have different loggers that u want different 
     * messages to be linked
     * 
     * @param string $call_sig
     */
    public function setCallSignature(string $call_sig):void{
		$this->call_sig = $call_sig;
	  }
	  
	/**
	 * @param FullStack|array{} $full_stack_data empty if no full stack was asked for
	 */
	abstract protected function log(string $inp,Severity $severity,array $full_stack_data):void;
	
	/**
	 * Translate to string the input, how to output? that depends on how
	 * you implemented the `log` method
	 */
	protected function tlog(mixed $inp,Severity $severity,bool $full_stack):void{
	    $text_inp        = '';
	    $full_stack_data = [];
	    
	    //---------------------------------------------------------------
	    
		if ($inp === null){
		    $text_inp = '[NULL input]';
			
		}elseif($inp instanceof \Throwable){
		    $text_inp = (string)$inp;//cast to string
			
		}elseif(!is_string($inp) && !is_numeric($inp)){
			if($this->use_low_memory_footprint){
			    $text_inp = match (gettype($inp)){
			        'array'  => 'ARRAY: ' . substr(print_r($inp,true),0,1000),
			        'object' => 'OBJECT ['.get_class($inp).'] ' . substr(print_r($inp,true),0,1000),
			        default  => ' GOT TYPE OF VAR [' . gettype($inp) . ']' . substr(print_r($inp,true),0,1000)
			    };
				
			} else {
			    $text_inp = print_r($inp,true);
			}
			
		} else {
		    $text_inp = (string)$inp;
		}
		
		//---------------------------------------------------------------
		
		if($full_stack){
			$full_stack_data = [
			    'session'     => $_SESSION ?? [],
			    'request'     => ['AND THE RAW BODY IS'=>file_get_contents('php://input')] + $_REQUEST,
			    'server'      => $_SERVER,
			    'subscribers' => $this->get_full_stack_subscribers_data()
			];
		}
		
		//---------------------------------------------------------------
		
		$this->log($text_inp,$severity,$full_stack_data);
	}

	/**
	 * @param string $log_name the file name in case of the File* loggers
	 * @param string $endpoint where the log is written to: folder, db, rest server etc. Use a DSN if it needs more than one value
	 * @param bool $use_low_memory_footprint do not dump big values completely
	 */
	final public function __construct(
	    protected readonly string $log_name,
	    protected readonly Severity $verbosity,
	    protected readonly string $endpoint='',
	    protected private(set) bool $use_low_memory_footprint=false
	){
		$this->init();
	}
	
	/**
	 * A hook to add your code to run right after the constructor is done
	 * but before it returns
	 */
	protected function init():void{
	}
	
	/**
	 * Subscribe external object/function with their own state so it can be added to any log entry, if
	 * wanted
	 * 
	 * For example
	 * 
	 * class db{
	 *    private string $last_query;
	 *    private array  $last_result;
	 *    
	 *    public function send_to_log():array{
	 *     return [
	 *         'last_query'=>$this->last_query(),
	 *         'last_result'=>$this->last_result()
	 *     ];
	 *    }
	 * }
	 * 
	 * //In your bootstrap piece
	 * $myDb = new db();
	 * $logger->full_stack_subscribe(fn()=>$myDb->send_to_log(),'MyDB data');
	 * 
	 * @param callable():mixed $func
	 * @param string $label
	 */
	public function full_stack_subscribe(callable $func,string $label):void{
	    $this->full_stack_subscribers[$label] = $func(...);
	}
	
	/**
	 * Loops on callables and put it into an array
	 * @return array<string,string>
	 */
	protected function get_full_stack_subscribers_data():array{
	    $debug_data = [];
	    foreach($this->full_stack_subscribers as $label=>$subscriber){
	        $debug_data[$label] = print_r($subscriber(),true);
	    }
	    return $debug_data;
	}
	
	/**
	 * Is this severity logged? Ask before you build an expensive message.
	 */
	public function logs(Severity $severity):bool{
		return $severity->value <= $this->verbosity->value;
	}

	public function debug(mixed $inp):void{
		if($this->logs(Severity::Debug)){
			$this->tlog($inp,Severity::Debug,false);
		}
	}
	
	public function info(mixed $inp,bool $full_stack):void{
		if($this->logs(Severity::Info)){
			$this->tlog($inp,Severity::Info,$full_stack);
		}
	}
	
	public function warning(mixed $inp,bool $full_stack):void{
		if($this->logs(Severity::Warning)){
			$this->tlog($inp,Severity::Warning,$full_stack);
		}
	}

	public function error(mixed $inp,bool $full_stack):void{
		if($this->logs(Severity::Error)){
			$this->tlog($inp,Severity::Error,$full_stack);
		}
	}
	
	public function fatal(mixed $inp,bool $full_stack):void{
		if($this->logs(Severity::Fatal)){
			$this->tlog($inp,Severity::Fatal,$full_stack);
		}
	}
	
	/**
	 * This will prevent some big log dumps on crashes.
	 * Turn this on only after memory issues are found.
	 * 
	 * @param bool $use_low_memory_footprint
	 */
	final public function setUseLowMemoryFootprint(bool $use_low_memory_footprint):void{
		$this->use_low_memory_footprint = $use_low_memory_footprint;
	}
}
