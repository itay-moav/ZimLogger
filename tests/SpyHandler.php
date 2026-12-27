<?php
declare(strict_types=1);

namespace ZimLogger\Tests;

use ZimLogger\Handlers\aLogHandler;
use ZimLogger\Severity;

final class SpyHandler extends aLogHandler{
    /** @var list<array{string,Severity,array<mixed>}> */
    public array $entries = [];

    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
        $this->entries[] = [$inp,$severity,$full_stack_data];
    }
}
