<?php
declare(strict_types=1);

namespace ZimLogger\Tests;

use PHPUnit\Framework\TestCase;
use ZimLogger\Handlers\File;
use ZimLogger\Severity;

final class ZimLoggerTest extends TestCase{
    /** The contract with log shippers. */
    public function test_file_line_format():void{
        $dir = sys_get_temp_dir() . '/zim_' . bin2hex(random_bytes(6)) . '/';
        mkdir($dir);
        $l = new File('c_',Severity::Debug,$dir);
        $l->setCallSignature('sig');
        $l->debug('m'); $l->info('m',false); $l->warning('m',false); $l->error('m',false); $l->fatal('m',false);
        $file  = (glob($dir . '*') ?: [''])[0];
        $lines = explode(PHP_EOL,trim((string)file_get_contents($file)));
        unlink($file);
        rmdir($dir);
        self::assertCount(5,$lines);
        foreach($lines as $i=>$line){
            self::assertMatchesRegularExpression('/^\[' . (4-$i) . '\]\[(\d{2}:\d{2}:\d{2})\] \[sig\] m$/',$line);
        }
    }
}
