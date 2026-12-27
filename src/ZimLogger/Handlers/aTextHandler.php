<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * A handler that writes text. The only place that knows how an entry looks.
 */
abstract class aTextHandler extends aLogHandler{

    #[\Override]
    protected function log(string $inp,Severity $severity,array $full_stack_data):void{
        $full_stack = $full_stack_data === [] ? '' : '[FULL STACK]' . PHP_EOL . print_r($full_stack_data,true) . PHP_EOL;
        $this->write($this->prefix($severity) . $this->text($inp,$severity) . PHP_EOL . $full_stack);
    }

    /**
     * Log shippers parse this, do not change it: [severity][HH:MM:SS] [signature] message
     */
    protected function prefix(Severity $severity):string{
        return "[{$severity->value}][" . date('h:i:s') . "] [{$this->call_sig}] ";
    }

    protected function text(string $inp,Severity $severity):string{
        return $inp;
    }

    /**
     * @param string $entry one complete entry. Write it with one call, or entries of parallel processes get mixed
     */
    abstract protected function write(string $entry):void;
}
