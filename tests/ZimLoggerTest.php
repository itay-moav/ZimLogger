<?php
declare(strict_types=1);

namespace ZimLogger\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZimLogger\MainZim;
use ZimLogger\Severity;
use ZimLogger\Handlers\{aLogHandler,ColoredFile,ColoredStdout,File,Nan,Stdio};

final class ZimLoggerTest extends TestCase{
    private string $dir;
    /** @var array<mixed> */
    private array $server;
    private string $zone;

    protected function setUp():void{
        $this->dir = sys_get_temp_dir() . '/zim_' . bin2hex(random_bytes(6)) . '/';
        mkdir($this->dir);
        $this->server = $_SERVER;
        $_SERVER = ['REQUEST_URI'=>'/x'];//never let the real environment reach a log
        $this->zone = date_default_timezone_get();
    }

    protected function tearDown():void{
        date_default_timezone_set($this->zone);
        $_SERVER = $this->server;
        $_REQUEST = [];
        unset($_SESSION);
        array_map(unlink(...),glob($this->dir . '*') ?: []);
        rmdir($this->dir);
    }

    private function content():string{
        return implode('',array_map(fn(string $f):string=>(string)file_get_contents($f),glob($this->dir . '*') ?: []));
    }

    public function test_verbosity_gate():void{
        $l = new SpyHandler('x',Severity::Warning);
        $l->debug('d'); $l->info('i',false); $l->warning('w',false); $l->error('e',false); $l->fatal('f',false);
        self::assertSame(['w','e','f'],array_column($l->entries,0));
    }

    /** @return iterable<string,array{mixed,string}> */
    public static function inputs():iterable{
        yield 'null'   => [null,'[NULL input]'];
        yield 'empty'  => ['',''];
        yield 'int'    => [5,'5'];
        yield 'float'  => [1.5,'1.5'];
        yield 'false'  => [false,''];
        yield 'true'   => [true,'1'];
        yield 'array'  => [['a'=>1],print_r(['a'=>1],true)];
        yield 'object' => [(object)['a'=>1],print_r((object)['a'=>1],true)];
    }

    #[DataProvider('inputs')]
    public function test_input_to_text(mixed $inp,string $expected):void{
        $l = new SpyHandler('x',Severity::Debug);
        $l->debug($inp);
        self::assertSame($expected,$l->entries[0][0]);
    }

    public function test_throwable_has_message_and_trace():void{
        $l = new SpyHandler('x',Severity::Debug);
        $l->debug(new \RuntimeException('boom'));
        self::assertStringContainsString('boom',$l->entries[0][0]);
        self::assertStringContainsString('#0',$l->entries[0][0]);
    }

    /** @return iterable<string,array{string,class-string}> */
    public static function handlers():iterable{
        yield 'short'      => ['File',File::class];
        yield 'lower case' => ['file',File::class];
        yield 'sink'       => ['Nan',Nan::class];
        yield 'full'       => [Stdio::class,Stdio::class];
        yield 'own'        => [SpyHandler::class,SpyHandler::class];
        yield 'backslash'  => ['\\' . SpyHandler::class,SpyHandler::class];
        yield 'underscore' => ['My_Handler',OtherHandler::class];//an alias, see the test
    }

    /** @param class-string $class */
    #[DataProvider('handlers')]
    public function test_factory(string $name,string $class):void{
        if(!class_exists('My_Handler')){
            class_alias(OtherHandler::class,'My_Handler');
        }
        self::assertSame($class,MainZim::factory('x',$name,4)::class);
    }

    public function test_factory_refuses_other_classes():void{
        $this->expectException(\InvalidArgumentException::class);
        MainZim::factory('x','\stdClass',4);
    }

    public function test_factory_refuses_unknown_names():void{
        $this->expectException(\InvalidArgumentException::class);
        MainZim::factory('x','Nope',4);
    }

    public function test_factory_refuses_unknown_verbosity():void{
        $this->expectException(\ValueError::class);
        MainZim::factory('x','Nan',9);
    }

    /** The contract with log shippers. */
    public function test_file_line_format():void{
        $l = new File('c_',Severity::Debug,$this->dir);
        $l->setCallSignature('sig');
        $l->debug('m'); $l->info('m',false); $l->warning('m',false); $l->error('m',false); $l->fatal('m',false);
        $lines = explode(PHP_EOL,trim($this->content()));
        self::assertCount(5,$lines);
        foreach($lines as $i=>$line){
            self::assertMatchesRegularExpression('/^\[' . (4-$i) . '\]\[(\d{2}:\d{2}:\d{2})\] \[sig\] m$/',$line);
        }
    }

    public function test_file_name():void{
        (new File('n_',Severity::Debug,$this->dir))->debug('m');
        (new File($this->dir . 'whole_',Severity::Debug))->debug('m');
        self::assertFileExists($this->dir . 'n_' . date('m_d_Y') . '.log');
        self::assertFileExists($this->dir . 'whole_' . date('m_d_Y') . '.log');
    }

    public function test_new_day_gives_a_new_file():void{
        $l = new File('d_',Severity::Debug,$this->dir);
        date_default_timezone_set('Pacific/Kiritimati');//UTC+14
        $l->debug('a');
        date_default_timezone_set('Pacific/Niue');//UTC-11, always another date
        $l->debug('b');
        self::assertCount(2,glob($this->dir . 'd_*') ?: []);
    }

    public function test_deleted_file_is_created_again():void{
        $l = new File('g_',Severity::Debug,$this->dir);
        $l->debug('a');
        unlink((glob($this->dir . 'g_*') ?: [''])[0]);
        $l->debug('b');
        self::assertStringEndsWith('b' . PHP_EOL,$this->content());
    }

    public function test_unwritable_file_does_not_throw():void{
        $old = (string)ini_set('error_log',$this->dir . 'php_errors');
        try{
            (new File('x',Severity::Debug,$this->dir . 'no/such/folder/'))->error('lost?',false);
        }finally{
            ini_set('error_log',$old);
        }
        self::assertStringContainsString('lost?',$this->content());
    }

    public function test_entries_of_many_processes_stay_in_one_piece():void{
        $running = [];
        foreach([1,2,3,4] as $id){
            $p = proc_open([PHP_BINARY,__DIR__ . '/write_many.php',$this->dir,(string)$id],[],$pipes);
            self::assertIsResource($p);
            $running[] = $p;
        }
        foreach($running as $p){
            self::assertSame(0,proc_close($p));
        }
        $found = preg_match_all('/writer (\d)\R\[FULL STACK\](?:(?!\[FULL STACK\]).)*?\[WRITER\] => (\d)/s',$this->content(),$m);
        self::assertSame(800,$found);
        self::assertSame($m[1],$m[2]);
    }

    public function test_colored_file():void{
        $l = new ColoredFile('c_',Severity::Debug,$this->dir);
        $l->setCallSignature('sig');
        $l->error('oops',false);
        $l->debug('SELECT 1 FROM BRANDS');
        self::assertSame(1,substr_count($this->content(),'oops'));
        self::assertStringContainsString("[\033[38;5;9m1\033[0m]",$this->content());
        self::assertStringContainsString('[sig]',$this->content());
        self::assertStringContainsString("\033[38;5;14mSELECT\033[0m",$this->content());
        self::assertStringContainsString(' BRANDS',$this->content());
    }

    public function test_stdout_handlers_print_the_full_stack():void{
        $this->expectOutputRegex('/^m\R\[FULL STACK\].*REQUEST_URI.*\033\[1;31m\[1\] m\033\[0m\R\[FULL STACK\].*REQUEST_URI/s');
        (new Stdio('x',Severity::Debug))->error('m',true);
        (new ColoredStdout('x',Severity::Debug))->error('m',true);
    }

    public function test_low_memory_mode():void{
        $big = range(1,400000);
        $l = new SpyHandler('x',Severity::Debug,'',true);
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $l->debug($big);
        self::assertLessThan(1_000_000,memory_get_peak_usage() - $before);
        self::assertStringStartsWith('ARRAY(400000){0=>1',$l->entries[0][0]);
        self::assertLessThanOrEqual(1000,strlen($l->entries[0][0]));
        $loop = new \stdClass();
        $loop->me = $loop;
        $l->debug($loop);
        self::assertStringStartsWith('OBJECT [stdClass]',$l->entries[1][0]);
    }

    public function test_full_stack_keys_and_broken_subscriber():void{
        $l = new SpyHandler('x',Severity::Debug);
        $l->full_stack_subscribe(fn():array=>['q'=>1],'db');
        $l->full_stack_subscribe(fn():never=>throw new \RuntimeException('gone'),'bad');
        $l->error('the real problem',true);
        self::assertSame('the real problem',$l->entries[0][0]);
        self::assertSame(['session','request','server','subscribers'],array_keys($l->entries[0][2]));
        self::assertSame(['db'=>print_r(['q'=>1],true),'bad'=>'SUBSCRIBER FAILED: RuntimeException: gone'],$l->entries[0][2]['subscribers'] ?? null);
    }

    public function test_logging_while_logging_does_not_loop():void{
        $l = new SpyHandler('x',Severity::Debug);
        $l->full_stack_subscribe(function() use($l):string{ $l->error('again',true); return 'ok'; },'loop');
        $l->error('once',true);
        $l->error('next',false);
        self::assertSame(['again','once','next'],array_column($l->entries,0));
    }

    public function test_secrets_are_redacted():void{
        $_SESSION = ['user'=>['id'=>7,'access_token'=>'s1']];
        $_REQUEST = ['login'=>['Password'=>'s2','name'=>'bob']];
        $_SERVER  = ['HTTP_AUTHORIZATION'=>'s3','HTTP_COOKIE'=>'s4','DB_PASSWORD'=>'s5','REQUEST_URI'=>'/x'];
        $l = new SpyHandler('x',Severity::Debug);
        $l->error('m',true);
        $dump = print_r($l->entries[0][2],true);
        self::assertDoesNotMatchRegularExpression('/s[1-5]\b/',$dump);
        self::assertStringContainsString('bob',$dump);
    }

    public function test_harmless_keys_are_not_redacted():void{
        $_REQUEST = ['passing_score'=>'80','passed'=>'yes','user_pass'=>'s1','db_pwd'=>'s2','PHP_AUTH_PW'=>'s3'];
        $l = new SpyHandler('x',Severity::Debug);
        $l->error('m',true);
        $request = (array)($l->entries[0][2]['request'] ?? []);
        self::assertSame(['80','yes','[REDACTED]','[REDACTED]','[REDACTED]'],array_values(array_slice($request,0,5)));
    }

    public function test_redaction_never_changes_the_live_session():void{
        $_SESSION = ['user'=>['access_token'=>'live'],'csrf_token'=>'live'];
        $user  = &$_SESSION['user'];
        $token = &$_SESSION['csrf_token'];
        $l = new SpyHandler('x',Severity::Debug);
        $l->error('m',true);
        self::assertStringNotContainsString('live',print_r($l->entries[0][2],true));
        self::assertSame(['user'=>['access_token'=>'live'],'csrf_token'=>'live'],$_SESSION);
        self::assertSame(['access_token'=>'live'],$user);
        self::assertSame('live',$token);
    }

    public function test_session_that_contains_itself():void{
        $a = ['k'=>1];
        $a['self'] = &$a;
        $_SESSION = ['a'=>$a];
        $l = new SpyHandler('x',Severity::Debug);
        $l->error('m',true);
        self::assertStringContainsString('[TOO DEEP]',print_r($l->entries[0][2],true));
    }

    /** Runs code in a new PHP process and returns what it printed. */
    private function run_php(string $code,string ...$options):string{
        $code = 'require "' . dirname(__DIR__) . '/vendor/autoload.php"; $dir="' . $this->dir . '"; ' . $code;
        $p = proc_open([PHP_BINARY,'-d','display_errors=0','-d','log_errors=0',...array_values($options),'-r',$code],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p);
        $out = (string)stream_get_contents($pipes[1]);
        proc_close($p);
        return $out;
    }

    public function test_shutdown_function_can_log_after_out_of_memory():void{
        $this->run_php('$l = new ZimLogger\\Handlers\\File("o_",ZimLogger\\Severity::Debug,$dir);
            register_shutdown_function(function() use($l):void{ ini_set("memory_limit","256M"); $l->fatal("SHUTDOWN",false); });
            $l->debug(range(1,1500000));','-d','memory_limit=48M');
        self::assertStringEndsWith('SHUTDOWN' . PHP_EOL,$this->content());
    }

    public function test_renamed_file_is_created_again():void{
        $l = new File('r_',Severity::Debug,$this->dir);
        $l->debug('one');
        $file = (glob($this->dir . 'r_*') ?: [''])[0];
        rename($file,$this->dir . 'rotated');
        $l->debug('two');
        self::assertStringEndsWith('one' . PHP_EOL,(string)file_get_contents($this->dir . 'rotated'));
        self::assertStringEndsWith('two' . PHP_EOL,(string)file_get_contents($file));
    }

    public function test_error_handler_that_throws_does_not_reach_the_app():void{
        $old = (string)ini_set('error_log',$this->dir . 'php_errors');
        set_error_handler(fn(int $no,string $msg):never=>throw new \ErrorException($msg));
        try{
            (new File('x',Severity::Debug,$this->dir . 'no/such/folder/'))->error('lost?',false);
        }finally{
            restore_error_handler();
            ini_set('error_log',$old);
        }
        self::assertStringContainsString('lost?',$this->content());
    }

    public function test_file_name_can_be_changed_by_a_subclass():void{
        $l = new class('fixed',Severity::Debug,$this->dir) extends File{
            #[\Override]
            protected function file_name():string{ return $this->endpoint . $this->log_name . '.log'; }
        };
        $l->debug('m');
        self::assertFileExists($this->dir . 'fixed.log');
    }

    public function test_session_file_follows_the_session():void{
        $this->run_php('$l = new ZimLogger\\Handlers\\FilePerSession("s_",ZimLogger\\Severity::Debug,$dir);
            $l->debug("before"); session_id("abc"); $l->debug("after");');
        $names = array_map(basename(...),glob($this->dir . '*') ?: []);
        sort($names);
        self::assertCount(2,$names);
        self::assertStringStartsWith(substr(hash('sha256','abc'),0,16) . '-s_',$names[0]);
        self::assertStringStartsWith('nosession-s_',$names[1]);
    }

    public function test_low_memory_mode_shows_dates_and_resources():void{
        $l = new SpyHandler('x',Severity::Debug,'',true);
        $l->debug([new \DateTimeImmutable('2026-01-02T03:04:05Z'),STDIN,null]);
        self::assertStringContainsString('2026-01-02T03:04:05+00:00',$l->entries[0][0]);
        self::assertStringContainsString('Resource id #',$l->entries[0][0]);
        self::assertStringContainsString('2=>NULL',$l->entries[0][0]);
    }

    public function test_factory_refuses_abstract_handlers():void{
        $this->expectException(\InvalidArgumentException::class);
        MainZim::factory('x',aLogHandler::class,4);
    }

    public function test_shortcuts_before_a_logger_is_set():void{
        $code = 'require "' . dirname(__DIR__) . '/vendor/autoload.php"; ZimLogger\MainZim::include_shortcuts(); ZimLogger\MainZim::include_shortcuts(); dbgn(1); warning("early"); echo "alive";';
        $p = proc_open([PHP_BINARY,'-r',$code],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p);
        self::assertSame('alive',stream_get_contents($pipes[1]));
        self::assertMatchesRegularExpression('/^\[2\]\[[\d:]{8}\] \[\] early$/',trim((string)stream_get_contents($pipes[2])));
        self::assertSame(0,proc_close($p));
    }

    public function test_shortcuts():void{
        $l = new SpyHandler('x',Severity::Debug);
        MainZim::include_shortcuts();
        MainZim::$GlobalLogger = $l;
        dbg('a'); dbgn(1.5); dbgr('t',[1]); info('i'); warning('w'); error('e'); fatal('f');
        $line = '===================';
        self::assertSame(['a',"{$line}1.5{$line}","{$line}t{$line}",print_r([1],true),'i','w','e','f'],array_column($l->entries,0));
    }
}
