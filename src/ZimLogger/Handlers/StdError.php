<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

/**
 * RELAX!!! STD means STandarD error
 */
class StdError extends aTextHandler{

    #[\Override]
    protected function write(string $entry):void{
        @file_put_contents('php://stderr',$entry);//no check: there is no other place to write to
    }
}
