<?php

require_once __DIR__ . '/Logger.php';

class RequestLoggingMiddleware
{
    public static function logResponse($status)
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $userId = $_SESSION['auth_user']['id'] ?? '-';
        Logger::info(sprintf('%s %s status=%d user=%s', $method, $path, $status, $userId));
    }

    public static function logError(Throwable $exception, $status)
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'CLI';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        Logger::error(sprintf(
            '%s %s status=%d %s',
            $method,
            $path,
            $status,
            $exception->getMessage()
        ));
    }
}
