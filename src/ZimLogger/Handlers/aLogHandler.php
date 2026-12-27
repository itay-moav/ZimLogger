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
    private const int REDACT_DEPTH        = 10;
    private const int REDACT_TEXT_DEPTH   = 20;
    private const int MAX_NESTED_ENTRIES  = 2;
    private const string SECRET_KEYS      = '/passw|(^|_)pass\d*$|pwd|(^|_)pw$|passphrase|passcode|credential|jwt|dsn$|secret|token|authorization|auth_digest|cookie|(api|access|private)[-_]?key/i';

    /**
     * Links entries of different loggers. Part of the log line.
     */
    protected string $call_sig = '';

    /**
     * @var array<string,\Closure():mixed>
     */
    private array $full_stack_subscribers = [];

    /**
     * How many entries are being written right now. More than one means that a handler or a subscriber logs by itself.
     * A counter and not a flag: a fatal error skips the finally block, and the shutdown function must still be able to log.
     */
    private int $open_entries = 0;

    private ?bool $debug_on = null;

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
        if($this->debug_on ??= $this->logs(Severity::Debug)){//asked only once, this is by far the most frequent call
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
        if($this->open_entries === self::MAX_NESTED_ENTRIES){
            return;
        }
        $this->open_entries++;
        try{
            $this->log($this->to_text($inp),$severity,$full_stack ? $this->full_stack_data() : []);
        }catch(\Throwable $e){//the input can not be turned into text, or the handler failed. The app must go on
            error_log('ZimLogger could not log: ' . $e::class . ': ' . $e->getMessage());
        }finally{
            $this->open_entries--;
        }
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
     * Values of keys like password, token or cookie are always hidden, on purpose without a switch.
     * Not covered: secrets inside a message, an object, the data of a subscriber or the text of a harmless key (see README).
     *
     * @return FullStack
     */
    private function full_stack_data():array{
        $session = (array)($_SESSION ?? []);//some session libraries put an object there
        $request = array_map(fn():string=>'[REDACTED]',array_intersect_key($_REQUEST,$_COOKIE)) + $_REQUEST;//without request_order in php.ini it has the cookies
        $server  = $_SERVER;
        $body    = (string)file_get_contents('php://input',length:self::RAW_BODY_MAX_LENGTH + 1);
        if(strlen($body) > self::RAW_BODY_MAX_LENGTH){
            $body = '';
            $request['THE RAW BODY IS TOO BIG'] = $server['CONTENT_LENGTH'] ?? 'unknown size';
        }
        $is_secret = [];
        $session   = self::redact($session,$is_secret,self::REDACT_DEPTH) ?? $session;
        $request   = self::redact($request,$is_secret,self::REDACT_DEPTH) ?? $request;
        $folders   = ['PWD'=>false,'OLDPWD'=>false];//not a password
        $server    = self::redact_server_text(self::redact($server,$folders,self::REDACT_DEPTH) ?? $server);
        $body      = self::redact_body($body,$is_secret);
        $request['AND THE RAW BODY IS'] = $body;
        return ['session'=>$session,'request'=>$request,'server'=>$server,'subscribers'=>$this->subscribers_data()];
    }

    /**
     * @param array<mixed> $data
     * @param array<string,bool> $is_secret keys that were checked already, big sessions repeat the same keys
     * @param array<string,true> $parents the references we are inside of
     * @return array<mixed>|null null if there is nothing to hide, so clean data is never copied
     */
    private static function redact(array $data,array &$is_secret,int $depth,array $parents=[]):?array{
        $clean = null;
        foreach($data as $key=>$value){
            if(is_string($key) && ($is_secret[$key] ??= preg_match(self::SECRET_KEYS,$key) === 1)){
                $new = '[REDACTED]';
            }elseif(is_array($value)){
                $id  = \ReflectionReference::fromArrayElement($data,$key)?->getId();//only a reference can lead back to a parent
                $new = $depth > 1 && !isset($parents[$id ?? '']) ? self::redact($value,$is_secret,$depth-1,$id === null ? $parents : $parents + [$id=>true]) : '[TOO DEEP]';
            }else{
                continue;
            }
            if($new !== null){
                if($clean === null){//value by value: a copy of $data shares its references, writing to it changes the live session
                    $clean = [];
                    foreach($data as $k=>$v){
                        $clean[$k] = $v;
                    }
                }
                $clean[$key] = $new;
            }
        }
        return $clean;
    }

    /**
     * The query string, the referer, argv or a database URL can have a secret inside a harmless key.
     *
     * @param array<mixed> $server
     * @return array<mixed>
     */
    private static function redact_server_text(array $server):array{
        $clean = [];//a new array, for the same reason as in redact()
        foreach($server as $key=>$value){
            $clean[$key] = match(true){
                is_string($value) => self::redact_text($value),
                is_array($value)  => self::redact_server_text($value),
                default           => $value
            };
        }
        return $clean;
    }

    /**
     * Hides the value in token=value and the user and password in scheme://user:password@host.
     */
    private static function redact_text(string $text):string{
        if(preg_match('/^--?([^\s=]+)=/',$text,$option) === 1 && preg_match(self::SECRET_KEYS,$option[1]) === 1){
            return $option[0] . '[REDACTED]';//one argument is one value, also with spaces in it
        }
        if(str_contains($text,'://')){
            $text = preg_replace('~://[^\s/?#]+@~','://[REDACTED]@',$text) ?? '[REDACTED]';
        }
        if(!str_contains($text,'=')){
            return $text;
        }
        return preg_replace_callback('/([^?&;\s=]+)=([^&;\s#]*)/',static function(array $m):string{
            $key = trim(strtr(rawurldecode($m[1]),'[]','__'),'-_');//user[pass] and --pass
            $hide = preg_match(self::SECRET_KEYS,$key) === 1 || substr_count($m[2],'=') > self::REDACT_TEXT_DEPTH;//a visitor can send a=a=a=... to use up the memory
            return $m[1] . '=' . ($hide ? '[REDACTED]' : self::redact_text($m[2]));
        },$text) ?? '[REDACTED]';
    }

    /**
     * @param array<string,bool> $is_secret
     */
    private static function redact_body(string $body,array &$is_secret):string{
        if($body === ''){
            return '';
        }
        $json = json_decode($body,true,flags:JSON_BIGINT_AS_STRING);
        if(!is_array($json)){
            return '[' . strlen($body) . ' bytes, not JSON]';//a form is already in $_REQUEST
        }
        $clean = self::redact($json,$is_secret,self::REDACT_DEPTH);
        return $clean === null ? $body : (string)json_encode($clean,JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /**
     * @return array<string,string>
     */
    private function subscribers_data():array{
        $data = [];
        foreach($this->full_stack_subscribers as $label=>$subscriber){
            try{
                $data[$label] = $this->to_text($subscriber());
            }catch(\Throwable $e){//a broken data source must not lose the log entry
                $data[$label] = 'SUBSCRIBER FAILED: ' . $e::class . ': ' . $e->getMessage();
            }
        }
        return $data;
    }
}
