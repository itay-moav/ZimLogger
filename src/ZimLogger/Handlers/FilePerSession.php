<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

/**
 * One file per session and day.
 */
class FilePerSession extends File{

    #[\Override]
    protected function file_name():string{
        return $this->endpoint . session_id() . '-' . $this->log_name . date('m_d_Y') . '.log';
    }
}
