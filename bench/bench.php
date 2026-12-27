<?php
declare(strict_types=1);
/**
 * Usage: env -i PATH="$PATH" HOME="$HOME" php bench/bench.php [folder of a ZimLogger checkout]
 * Prints microseconds per call (best of 5 rounds) and the extra peak memory in KB. Works with 2.x and 3.x.
 */
$src = ($argv[1] ?? dirname(__DIR__)) . '/src/';
spl_autoload_register(function(string $c) use($src):void{
    $f = $src . str_replace('\\','/',$c) . '.php';
    if(is_file($f)){ require $f; }
});
use ZimLogger\MainZim;
$_SERVER = ['REQUEST_URI'=>'/x','HTTP_COOKIE'=>'c'];
$dir = sys_get_temp_dir() . '/zimbench_' . getmypid() . '/';
mkdir($dir);
$rows = fn(array $extra):array=>array_map(fn(int $i):array=>['id'=>$i,'name'=>'someone'] + $extra,range(1,2000));
$small = ['user'=>['id'=>1,'roles'=>[1,2,3]]];
$clean = ['rows'=>$rows([])];
$dirty = ['rows'=>$rows(['token'=>'x'])];
MainZim::include_shortcuts();
$row   = ['id'=>5,'name'=>'someone','roles'=>[1,2,3]];
$big   = range(1,400000);
$cases = [
    'debug off: dbg'              => ['File',2,false,200000,fn()=>dbg($row)],
    'debug off: dbgn'             => ['File',2,false,200000,fn()=>dbgn('some title')],
    'debug off: dbgr'             => ['File',2,false,200000,fn()=>dbgr('some title',$row)],
    'Nan: fatal with array'       => ['Nan',0,false,50000,fn()=>fatal($row)],
    'File: string'                => ['File',4,false,20000,fn()=>dbg('a normal message')],
    'File: array'                 => ['File',4,false,20000,fn()=>dbg($row)],
    'File: new handler, 1 entry'  => ['File',4,false,5000,function() use($dir):void{ MainZim::setGlobalLogger('b_','File',4,$dir); dbg('a normal message'); }],
    'Full stack: small session'   => ['File',4,false,2000,function() use($small):void{ $_SESSION = $small; error('x',true); }],
    'Full stack: 2000 clean rows' => ['File',4,false,20,function() use($clean):void{ $_SESSION = $clean; error('x',true); }],
    'Full stack: 2000 secrets'    => ['File',4,false,20,function() use($dirty):void{ $_SESSION = $dirty; error('x',true); }],
    'ColoredFile: SQL'            => ['ColoredFile',4,false,5000,fn()=>dbg('SELECT a FROM b JOIN c ON b.i=c.i WHERE d=1 ORDER BY e')],
    'File: 400k items'            => ['File',4,false,2,fn()=>dbg($big)],
    'File: 400k items, low mem'   => ['File',4,true,2,fn()=>dbg($big)],
];
printf("%-28s %12s %12s\n",'case','us/call','peak KB');
foreach($cases as $name=>[$handler,$verbosity,$low,$n,$call]){
    MainZim::setGlobalLogger('b_',$handler,$verbosity,$dir,$low);
    $call();
    $best = INF;
    memory_reset_peak_usage();
    $mem = memory_get_usage();
    for($round=0;$round<5;$round++){
        $t = hrtime(true);
        for($i=0;$i<$n;$i++){ $call(); }
        $best = min($best,(hrtime(true)-$t)/$n/1000);
    }
    printf("%-28s %12.3f %12.0f\n",$name,$best,(memory_get_peak_usage()-$mem)/1024);
    array_map(unlink(...),glob($dir . '*') ?: []);
}
rmdir($dir);
