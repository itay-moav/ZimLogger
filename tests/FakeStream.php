<?php
declare(strict_types=1);

namespace ZimLogger\Tests;

/**
 * Stands in for php://input and php://stderr, and for a disk that is full.
 */
final class FakeStream{
    public static string $input = '';
    public static string $written = '';
    public static int $capacity = PHP_INT_MAX;
    /** @var resource|null set by PHP */
    public mixed $context = null;
    private int $position = 0;

    public function stream_open(string $path,string $mode):bool{
        return true;
    }

    public function stream_read(int $count):string{
        $out = substr(self::$input,$this->position,$count);
        $this->position += strlen($out);
        return $out;
    }

    public function stream_eof():bool{
        return $this->position >= strlen(self::$input);
    }

    public function stream_write(string $data):int{
        $data = substr($data,0,max(0,self::$capacity - strlen(self::$written)));
        self::$written .= $data;
        return strlen($data);
    }

    /** @return array<mixed> */
    public function stream_stat():array{
        return [];
    }

    /** Runs $code while every php:// stream is a FakeStream, and returns what was written. */
    public static function replace_php(string $input,callable $code):string{
        self::$input    = $input;
        self::$written  = '';
        self::$capacity = PHP_INT_MAX;
        stream_wrapper_unregister('php');
        stream_wrapper_register('php',self::class);
        try{
            $code();
        }finally{
            stream_wrapper_restore('php');
        }
        return self::$written;
    }
}
