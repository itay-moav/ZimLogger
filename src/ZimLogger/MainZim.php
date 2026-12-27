<?php
declare(strict_types=1);

namespace ZimLogger;

use ZimLogger\Handlers\aLogHandler;


/**
 * Logger Factory and manager, handles creating logs for systems and holding API for the current log.
 */
abstract class MainZim{
    
    /**
     * Includes the shortcuts file, assuming the autoloader can fins this file
     */
    static public function include_shortcuts():void{
        require __DIR__ . DIRECTORY_SEPARATOR . 'shortcuts.php';
    }
    
	/**
	 * @var aLogHandler global/default Logger to be used in the app.
	 * 
	 *             To change global Logger, simply use the factory again (or just instantiate 
	 *             the logger you want).
	 */
    
    static public aLogHandler $GlobalLogger;
	
	
    /**
	 * Sets the global logger as a static member in MainZim, it is the one who will be accessible from the dbg() functions 
	 * 
	 * @param string $log_name		A name for the log output (for example, if this is a file log, this would be part of the file name, usage
	 *								depends on the specific Logger class used.
	 * @param string $logger_classname	Logger type, depends on the class names u have under the Logger folder. Use the Logger_[USE_THIS] value
	 * 								as the available types.
	 * @param int|Severity $verbosity config files use the number
	 * @param string $endpoint     	The consumer where we write the log into, Can be a folder, db, rest server etc. If the resource you try 
	 *                              to write into requires a more complex data structure to connect (like username + password+port) Use
	 *                              DSN like formatted string to pass these values as one string
	 * 
	 * @param bool $use_low_memory_footprint This flag will prevent from a full dump of an object, as there might be huge objects which can cause out of memory errors.
	 *                                       Flag can also be used differently in each concrete logger 
	 *
	 * @return aLogHandler
	 */
    static public function setGlobalLogger(string $log_name,string $logger_classname,int|Severity $verbosity,string $endpoint='',bool $use_low_memory_footprint=false):aLogHandler{
	    return self::$GlobalLogger = self::factory($log_name,$logger_classname,$verbosity,$endpoint,$use_low_memory_footprint);
	}
		
	/**
	 * Creates a logger
	 * 
	 * @param string $log_name		A name for the log output (for example, if this is a file log, this would be part of the file name, usage
	 *								depends on the specific Logger class used.
	 * @param string $logger_classname	Logger type, depends on the class names u have under the Logger folder. Use the Logger_[USE_THIS] value
	 * 								as the available types.
	 * @param int|Severity $verbosity config files use the number
	 * @param string $endpoint     	The consumer where we write the log into, Can be a folder, db, rest server etc. If the resource you try 
	 *                              to write into requires a more complex data structure to connect (like username + password+port) Use
	 *                              DSN like formatted string to pass these values as one string
	 * @param bool $use_low_memory_footprint This flag will prevent from a full dump of an object, as there might be huge objects which can cause out of memory errors.
	 *                                       Flag can also be used differently in each concrete logger
	 *
	 * @return aLogHandler
	 */
	static public function factory(string $log_name,string $logger_classname,int|Severity $verbosity,string $endpoint='',bool $use_low_memory_footprint=false):aLogHandler{
	    $class_name = '';
	    if(strpos($logger_classname, '_')){
	        $class_name = '\\' . $logger_classname;  
	    } elseif(strpos($logger_classname, '\\') !== false){
	        $class_name = $logger_classname;
	    } else {
	        $class_name = '\ZimLogger\Handlers\\' . ucfirst($logger_classname);
	    }
	    return self::factory2($log_name,$class_name,$verbosity,$endpoint,$use_low_memory_footprint);
	}
		
	/**
	 * 
	 * @param string $log_name
	 * @param string $logger_full_classname
	 * @param int|Severity $verbosity
	 * @param string $endpoint     	The consumer where we write the log into, Can be a folder, db, rest server etc. If the resource you try 
	 *                              to write into requires a more complex data structure to connect (like username + password+port) Use
	 *                              DSN like formatted string to pass these values as one string
	 * @param bool $use_low_memory_footprint
	 * @return aLogHandler
	 */
	static public function factory2(string $log_name,string $logger_full_classname,int|Severity $verbosity,string $endpoint='',bool $use_low_memory_footprint=false):aLogHandler{
	    if(!is_subclass_of($logger_full_classname,aLogHandler::class)){
	        throw new \InvalidArgumentException("[{$logger_full_classname}] is not a ZimLogger handler");
	    }
	    return new $logger_full_classname($log_name,is_int($verbosity) ? Severity::from($verbosity) : $verbosity,$endpoint,$use_low_memory_footprint);
	}
	
	/**
	 * Switches the current logger to use a low memory foot print.
	 * until this becomes an issue, this value will not pass on if current logger is switched inside the same session.
	 */
	static public function globalLoggerUseLowMemoryFootprint():void{
		self::$GlobalLogger->setUseLowMemoryFootprint(true);
	}
	
	/**
	 * Subscribe callable datasource to the default logger.
	 * 
	 * @param callable():mixed $func
	 * @param string $label
	 */
	static public function full_stack_subscribe_to_default(callable $func,string $label):void{
	    self::$GlobalLogger->full_stack_subscribe($func,$label);
	}
}
