<?php

class Logger
{
    public static function info($message)
    {
        self::write('info.log', 'INFO', $message);
    }

    public static function error($message)
    {
        self::write('error.log', 'ERROR', $message);
    }

    private static function write($fileName, $level, $message)
    {
        $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $timestamp = date('Y-m-d H:i:s');
        $line = sprintf("[%s] [%s] %s\n", $timestamp, $level, $message);
        file_put_contents($directory . DIRECTORY_SEPARATOR . $fileName, $line, FILE_APPEND | LOCK_EX);
    }
}
