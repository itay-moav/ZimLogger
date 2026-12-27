<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

class FilePerSession extends File{
    
    #[\Override]
    protected function init():void{
        $this->file_name = $this->endpoint . session_id() . '-' . $this->log_name . date('m_d_Y') . '.log';
	}
}
