<?php
declare(strict_types=1);

namespace ZimLogger\Tests;

use ZimLogger\Handlers\aLogHandler;
use ZimLogger\Severity;

class OtherHandler extends aLogHandler{
    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
    }
}
