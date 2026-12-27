<?php
declare(strict_types=1);

namespace ZimLogger;

use ZimLogger\Handlers\{aLogHandler,ColoredFile,ColoredStdout,File,FilePerSession,Nan,StdError,Stdio};

/**
 * Creates handlers and holds the global one.
 */
final class MainZim{

    /**
     * Short names for config files. Any other name is a full class name.
     * @var array<string,class-string<aLogHandler>>
     */
    private const array BUILT_IN = [
        'coloredfile'    => ColoredFile::class,
        'coloredstdout'  => ColoredStdout::class,
        'file'           => File::class,
        'filepersession' => FilePerSession::class,
        'nan'            => Nan::class,
        'stderror'       => StdError::class,
        'stdio'          => Stdio::class
    ];

    /**
     * The logger behind dbg(), error() and the other shortcuts. Assign another handler to replace it.
     */
    public static aLogHandler $GlobalLogger;

    private function __construct(){}

    /**
     * Loads the global functions dbg(), error() etc. Until a logger is set they write warnings and up to stderr.
     */
    public static function include_shortcuts():void{
        self::$GlobalLogger ??= new StdError('zim_no_logger_set',Severity::Warning);
        require_once __DIR__ . '/shortcuts.php';
    }

    /**
     * @param string $handler see factory()
     * @param int|Severity $verbosity config files use the number
     */
    public static function setGlobalLogger(string $log_name,string $handler,int|Severity $verbosity,string $endpoint='',bool $use_low_memory_footprint=false):aLogHandler{
        return self::$GlobalLogger = self::factory($log_name,$handler,$verbosity,$endpoint,$use_low_memory_footprint);
    }

    /**
     * @param string $handler a short name (File, Stdio, Nan ...) or the full class name of your own handler
     * @param int|Severity $verbosity config files use the number
     * @throws \InvalidArgumentException not a handler
     * @throws \ValueError not a verbosity level
     */
    public static function factory(string $log_name,string $handler,int|Severity $verbosity,string $endpoint='',bool $use_low_memory_footprint=false):aLogHandler{
        $class = self::BUILT_IN[strtolower($handler)] ?? ltrim($handler,'\\');
        if(!is_subclass_of($class,aLogHandler::class) || new \ReflectionClass($class)->isAbstract()){
            throw new \InvalidArgumentException("[{$handler}] is not a ZimLogger handler");
        }
        return new $class($log_name,is_int($verbosity) ? Severity::from($verbosity) : $verbosity,$endpoint,$use_low_memory_footprint);
    }
}
