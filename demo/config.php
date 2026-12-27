<?php
declare(strict_types=1);

/**
 * What an app keeps in its config file: only strings, numbers and booleans.
 */
return [
    'log_name'   => 'coffee_',
    'handler'    => 'ColoredStdout',//a short name, or the full class name of your own handler
    'verbosity'  => 4,//0 fatal, 1 error, 2 warning, 3 info, 4 debug
    'endpoint'   => __DIR__ . '/logs/',//for the file handlers: a prefix, so a folder ends with a slash
    'low_memory' => false
];
