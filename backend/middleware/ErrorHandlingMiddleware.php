<?php

require_once __DIR__ . '/Logger.php';

class ErrorHandlingMiddleware
{
    public static function handle(Throwable $exception)
    {
        $status = 500;
        $message = 'Internal server error.';

        if ($exception instanceof InvalidArgumentException) {
            $status = 400;
            $message = $exception->getMessage();
        } elseif ($exception instanceof RuntimeException) {
            $status = 500;
            $message = 'Internal server error.';
        }

        Logger::error(sprintf(
            'status=%d %s',
            $status,
            $exception->getMessage()
        ));
        \Flight::json(['error' => $message], $status);
    }
}
