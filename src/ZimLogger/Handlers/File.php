<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

/**
 * One file per day: {endpoint}{log name}{m_d_Y}.log. The endpoint is a plain prefix, end a folder with a slash.
 */
class File extends aTextHandler{

    /**
     * @var resource|null
     */
    private mixed $stream = null;

    private string $open_file = '';

    private int|false $open_inode = false;

    /**
     * Asked for every entry, so the name may change while the process runs.
     */
    protected function file_name():string{
        return $this->endpoint . $this->log_name . date('m_d_Y') . '.log';
    }

    /**
     * A log that can not be written must not break the app, the entry goes to the PHP error log.
     * No flock: one write in append mode stays in one piece, and a lock can block every other process.
     */
    #[\Override]
    protected function write(string $entry):void{
        try{//an error handler of the app may throw, even with @
            $stream  = $this->stream();
            $written = $stream !== null && @fwrite($stream,$entry) === strlen($entry);
        }catch(\Throwable){
            $written = false;
        }
        if(!$written){
            $this->stream = null;
            error_log("ZimLogger could not write [{$this->open_file}]: " . substr($entry,0,1000));
        }
    }

    /**
     * Stays open between entries. Opened again if the name changed, or if the file was deleted or renamed.
     *
     * @return resource|null
     */
    private function stream():mixed{
        $file = $this->file_name();
        if($file === $this->open_file && is_resource($this->stream) && $this->is_same_file($file)){
            return $this->stream;
        }
        $this->stream     = null;
        $this->open_file  = $file;
        $this->stream     = @fopen($file,'a') ?: null;
        $this->open_inode = $this->stream === null ? false : (fstat($this->stream)['ino'] ?? false);
        return $this->stream;
    }

    private function is_same_file(string $file):bool{
        clearstatcache(true,$file);
        return is_file($file) && fileinode($file) === $this->open_inode;
    }
}
