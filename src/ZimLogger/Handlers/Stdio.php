<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * Prints the message only, for scripts that a person runs.
 */
class Stdio extends aTextHandler{

    #[\Override]
    protected function prefix(Severity $severity):string{
        return '';
    }

    #[\Override]
    protected function write(string $entry):void{
        echo $entry;
    }
}
