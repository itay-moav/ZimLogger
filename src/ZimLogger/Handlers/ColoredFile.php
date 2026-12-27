<?php
declare(strict_types=1);

namespace ZimLogger\Handlers;

use ZimLogger\Severity;

/**
 * For reading in a terminal. Debug entries have their SQL keywords colored.
 */
class ColoredFile extends File{

    private const int RED   = 9,
                      GREEN = 2,
                      WHITE = 14,
                      GRAY  = 7;

    private const string SQL_KEYWORDS = '/\b(?:INSERT INTO|DUPLICATE KEY|GROUP BY|ORDER BY|UPDATE|VALUES|UNION|SELECT|DISTINCT|FROM|WHERE|LIMIT|OFFSET|JOIN|LEFT|BETWEEN|SET|AND|OR|ON|AS|IN|ASC|DESC|COUNT|ROUND|RAND|CONCAT|GROUP_CONCAT|SQL_CALC_FOUND_ROWS|FOUND_ROWS|UNIX_TIMESTAMP|FROM_UNIXTIME|NOW|TIME)\b/';

    #[\Override]
    protected function prefix(Severity $severity):string{
        $severity_out = self::color((string)$severity->value,$severity === Severity::Debug ? self::GREEN : self::RED);
        return "[{$severity_out}][" . self::color(date('H:i:s'),self::GRAY) . "] [{$this->call_sig}] ";
    }

    #[\Override]
    protected function text(string $inp,Severity $severity):string{
        return match($severity){
            Severity::Debug => preg_replace(self::SQL_KEYWORDS,self::color('$0',self::WHITE),$inp) ?? $inp,
            Severity::Info  => $inp,
            default         => self::color($inp,self::RED)
        };
    }

    private static function color(string $txt,int $color):string{
        return "\033[38;5;{$color}m{$txt}\033[0m";
    }
}
