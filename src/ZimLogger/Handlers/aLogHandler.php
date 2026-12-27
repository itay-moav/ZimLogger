<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * Decides if an entry is logged and turns the input into text. Where the text goes is up to log().
 *
 * @phpstan-type FullStack array{session:array<mixed>,request:array<mixed>,server:array<mixed>,subscribers:array<string,string>}
 */
abstract class aLogHandler{

    private const int LOW_MEMORY_LENGTH   = 1000;
    private const int LOW_MEMORY_DEPTH    = 3;
    private const int LOW_MEMORY_ITEMS    = 20;
    private const int RAW_BODY_MAX_LENGTH = 65536;
    /**
     * Links entries of different loggers. Part of the log line.
     */
    protected string $call_sig = '';

    /**
     * @var array<string,\Closure():mixed>
     */
    private array $full_stack_subscribers = [];

    private readonly bool $debug_on;

    /**
     * The arguments are readonly, also in init(). Keep a value that you calculate in a property of your own.
     *
     * @param string $endpoint a prefix for the log name (File), a DSN, etc. Depends on the handler
     */
    final public function __construct(
        protected readonly string $log_name,
        protected readonly Severity $verbosity,
        protected readonly string $endpoint='',
        protected private(set) bool $use_low_memory_footprint=false
    ){
        $this->debug_on = $this->logs(Severity::Debug);
        $this->init();
    }

    /**
     * Runs at the end of the constructor.
     */
    protected function init():void{
    }

    /**
     * @param FullStack|array{} $full_stack_data empty if no full stack was asked for
     */
    abstract protected function log(string $inp,Severity $severity,array $full_stack_data):void;

    /**
     * Is this severity logged? Ask before you build an expensive message.
     */
    public function logs(Severity $severity):bool{
        return $severity->value <= $this->verbosity->value;
    }

    public function debug(mixed $inp):void{
        if($this->debug_on){//calculated once, this is by far the most frequent call
            $this->process($inp,Severity::Debug,false);
        }
    }

    public function info(mixed $inp,bool $full_stack):void{
        if($this->logs(Severity::Info)){
            $this->process($inp,Severity::Info,$full_stack);
        }
    }

    public function warning(mixed $inp,bool $full_stack):void{
        if($this->logs(Severity::Warning)){
            $this->process($inp,Severity::Warning,$full_stack);
        }
    }

    public function error(mixed $inp,bool $full_stack):void{
        if($this->logs(Severity::Error)){
            $this->process($inp,Severity::Error,$full_stack);
        }
    }

    public function fatal(mixed $inp,bool $full_stack):void{
        if($this->logs(Severity::Fatal)){
            $this->process($inp,Severity::Fatal,$full_stack);
        }
    }

    final public function setCallSignature(string $call_sig):void{
        $this->call_sig = $call_sig;
    }

    /**
     * Describe big values in up to 1000 characters instead of dumping them.
     */
    final public function setUseLowMemoryFootprint(bool $use_low_memory_footprint):void{
        $this->use_low_memory_footprint = $use_low_memory_footprint;
    }

    /**
     * Adds the state of another object (db client, redis client) to every full stack entry:
     * $logger->full_stack_subscribe(fn()=>$my_db->getDebugData(),'my db');
     *
     * @param callable():mixed $func
     */
    final public function full_stack_subscribe(callable $func,string $label):void{
        $this->full_stack_subscribers[$label] = $func(...);
    }

    private function process(mixed $inp,Severity $severity,bool $full_stack):void{
        $this->log($this->to_text($inp),$severity,$full_stack ? $this->full_stack_data() : []);
    }

    private function to_text(mixed $inp):string{
        return match(true){
            is_string($inp)                             => $inp,
            $inp === null                               => '[NULL input]',
            is_int($inp), is_float($inp),
            $inp instanceof \Throwable                  => (string)$inp,
            $this->use_low_memory_footprint             => substr(self::short_dump($inp,self::LOW_MEMORY_DEPTH),0,self::LOW_MEMORY_LENGTH),
            default                                     => print_r($inp,true)
        };
    }

    /**
     * Never walks (or copies) the whole value.
     */
    private static function short_dump(mixed $value,int $depth):string{
        if(!is_array($value) && !is_object($value)){
            return match(true){
                is_string($value)   => substr($value,0,200),
                is_resource($value) => print_r($value,true),
                default             => var_export($value,true)
            };
        }
        if($value instanceof \DateTimeInterface){//has no properties
            return $value->format(DATE_ATOM);
        }
        $items = is_array($value) ? $value : get_mangled_object_vars($value);
        $out   = is_array($value) ? 'ARRAY(' . count($value) . ')' : 'OBJECT [' . $value::class . ']';
        if($depth === 0){
            return $out;
        }
        $parts = [];
        foreach($items as $key=>$item){
            if(count($parts) === self::LOW_MEMORY_ITEMS){
                $parts[] = '...';
                break;
            }
            $parts[] = str_replace("\0",':',(string)$key) . '=>' . self::short_dump($item,$depth-1);
        }
        return $out . '{' . implode(', ',$parts) . '}';
    }

    /**
     * @return FullStack
     */
    private function full_stack_data():array{
        $session = $_SESSION ?? [];
        $request = $_REQUEST;
        $server  = $_SERVER;
        $body    = (string)file_get_contents('php://input',length:self::RAW_BODY_MAX_LENGTH + 1);
        if(strlen($body) > self::RAW_BODY_MAX_LENGTH){
            $body = '';
            $request['THE RAW BODY IS TOO BIG'] = $server['CONTENT_LENGTH'] ?? 'unknown size';
        }
        $request['AND THE RAW BODY IS'] = $body;
        return ['session'=>$session,'request'=>$request,'server'=>$server,'subscribers'=>$this->subscribers_data()];
    }

    /**
     * @return array<string,string>
     */
    private function subscribers_data():array{
        $data = [];
        foreach($this->full_stack_subscribers as $label=>$subscriber){
            $data[$label] = $this->to_text($subscriber());
        }
        return $data;
    }
}
