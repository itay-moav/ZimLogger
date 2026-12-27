<?php
declare(strict_types=1);

namespace ZimLogger;

/**
 * The value is part of the log line format, do not renumber.
 */
enum Severity:int{
    case Fatal   = 0;
    case Error   = 1;
    case Warning = 2;
    case Info    = 3;
    case Debug   = 4;
}
