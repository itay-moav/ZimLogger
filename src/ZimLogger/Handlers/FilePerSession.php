<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

/**
 * One file per session and day. The file name has a hash: the real id would let a reader of the folder take over the session.
 */
class FilePerSession extends File{

    #[\Override]
    protected function file_name():string{
        $session = (string)session_id();
        $prefix  = $session === '' ? 'nosession' : substr(hash('sha256',$session),0,16);
        return $this->endpoint . $prefix . '-' . $this->log_name . date('m_d_Y') . '.log';
    }
}
