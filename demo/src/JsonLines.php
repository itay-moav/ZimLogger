<?php
declare(strict_types=1);

namespace ZimLogger\Demo;

use ZimLogger\Handlers\File;
use ZimLogger\Severity;

/**
 * Your own format: one JSON object per line. Everything about the file itself comes from File.
 */
final class JsonLines extends File{

    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
        $entry = ['time'=>date(DATE_ATOM),'severity'=>$severity->name,'signature'=>$this->call_sig,'message'=>$inp];
        if($full_stack_data !== []){
            $entry['full_stack'] = $full_stack_data;
        }
        $this->write(json_encode($entry,JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR) . PHP_EOL);
    }
}
