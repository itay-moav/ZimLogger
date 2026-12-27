<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

/**
 * One file per day: {endpoint}{log name}{m_d_Y}.log. The endpoint is a plain prefix, end a folder with a slash.
 */
class File extends aTextHandler{

    /**
     * Asked for every entry, so the name may change while the process runs.
     */
    protected function file_name():string{
        return $this->endpoint . $this->log_name . date('m_d_Y') . '.log';
    }

    #[\Override]
    protected function write(string $entry):void{
        $file = $this->file_name();
        if(file_put_contents($file,$entry,FILE_APPEND) === false){
            throw new \Exception("Could not write [{$file}]");
        }
    }
}
