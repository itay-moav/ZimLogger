<?php
declare(strict_types=1);

namespace ZimLogger\Demo;

use ZimLogger\Handlers\aTextHandler;

/**
 * Your own target: write() gets one complete entry as text. Here the web page prints the entries.
 */
final class InMemory extends aTextHandler{

    /**
     * @var list<string>
     */
    public private(set) array $entries = [];

    #[\Override]
    protected function write(string $entry):void{
        $this->entries[] = $entry;
    }
}
