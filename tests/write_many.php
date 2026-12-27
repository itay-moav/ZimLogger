<?php
declare(strict_types=1);
//run by ZimLoggerTest: php write_many.php {folder} {id}
/** @var array{string,string,string} $argv */
require __DIR__ . '/../vendor/autoload.php';
$_SERVER = ['WRITER'=>$argv[2]];
$l = new ZimLogger\Handlers\File('many_',ZimLogger\Severity::Debug,$argv[1]);
for($i=0;$i<200;$i++){
    $l->error("writer {$argv[2]}",true);
}
