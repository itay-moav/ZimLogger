<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

class ColoredStdout extends Stdio{

    #[\Override]
    protected function prefix(Severity $severity):string{
        $color = match($severity){
            Severity::Debug   => '0;39',//terminal default
            Severity::Info    => '1;35',//light purple
            Severity::Warning => '1;33',//yellow
            Severity::Error   => '1;31',//light red
            Severity::Fatal   => '0;31' //red
        };
        return "\033[{$color}m[{$severity->value}] ";
    }

    #[\Override]
    protected function text(string $inp,Severity $severity):string{
        return "{$inp}\033[0m";
    }
}
