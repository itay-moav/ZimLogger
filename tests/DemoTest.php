<?php
declare(strict_types=1);

namespace ZimLogger\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZimLogger\Demo\{CoffeeShop,FakeDb,InMemory,JsonLines};
use ZimLogger\{MainZim,Severity};

final class DemoTest extends TestCase{

    /** @var array<mixed> */
    private array $server;

    protected function setUp():void{
        MainZim::include_shortcuts();
        $this->server = $_SERVER;
        $_SERVER = ['REQUEST_URI'=>'/order?token=never-in-the-log'];
    }

    protected function tearDown():void{
        $_SERVER = $this->server;
    }

    /** @return iterable<string,array{string,int,bool,string}> */
    public static function orders():iterable{
        yield 'served'          => ['espresso',2,true,'Served 2 x espresso'];
        yield 'last cups'       => ['latte',4,true,'Buy more latte, 1 left'];
        yield 'too many'        => ['latte',9,false,'Can not serve 9 x latte, 5 left'];
        yield 'no cups'         => ['latte',0,false,'Can not serve 0 x latte, 5 left'];
        yield 'unknown drink'   => ['tea',1,false,'We do not sell [tea]'];
    }

    #[DataProvider('orders')]
    public function test_order(string $drink,int $cups,bool $served,string $logged):void{
        $l  = new InMemory('x',Severity::Debug);
        $db = new FakeDb(['latte'=>5,'espresso'=>20]);
        $l->full_stack_subscribe($db->debug_data(...),'db');
        MainZim::$GlobalLogger = $l;
        self::assertSame($served,new CoffeeShop($db)->order($drink,$cups));
        $log = implode('',$l->entries);
        self::assertStringContainsString($logged,$log);
        self::assertSame($drink === 'tea',str_contains($log,'[last_query] => SELECT cups'));
        self::assertStringNotContainsString('never-in-the-log',$log);
    }

    public function test_json_lines():void{
        $file = sys_get_temp_dir() . '/zim_json_' . bin2hex(random_bytes(6));
        $l    = new JsonLines('',Severity::Debug,$file);
        $l->setCallSignature('sig');
        $l->info("two\nlines",false);
        $l->error('m',true);
        $file .= date('m_d_Y') . '.log';
        $lines = explode(PHP_EOL,trim((string)file_get_contents($file)));
        unlink($file);
        self::assertCount(2,$lines);
        self::assertStringEndsWith('"severity":"Info","signature":"sig","message":"two\nlines"}',$lines[0]);
        self::assertStringContainsString('"REQUEST_URI":"/order?token=[REDACTED]"',$lines[1]);
    }

    /** @return iterable<string,array{list<string>,string}> */
    public static function scripts():iterable{
        yield 'terminal' => [['run.php'],'We do not sell [tea]'];
        yield 'web page' => [['public/index.php'],'<h1>Coffee shop</h1>'];
    }

    /** @param list<string> $script */
    #[DataProvider('scripts')]
    public function test_scripts_run(array $script,string $expected):void{
        $p = proc_open([PHP_BINARY,dirname(__DIR__) . '/demo/' . $script[0]],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        self::assertIsResource($p);
        $out = (string)stream_get_contents($pipes[1]);
        self::assertSame(0,proc_close($p));
        self::assertStringContainsString($expected,$out);
        self::assertStringNotContainsString('never-in-the-log',explode('<h2>',$out)[1] ?? $out);
    }
}
