<?php

require_once __DIR__ . '/AuthMiddleware.php';
require_once __DIR__ . '/Logger.php';

class RoleMiddleware
{
    public static function requireAdmin()
    {
        if (!AuthMiddleware::requireAuthenticated()) {
            return false;
        }

        if (($_SESSION['auth_user']['role'] ?? '') !== 'admin') {
            Logger::error(sprintf(
                'Forbidden: user=%s role=%s',
                $_SESSION['auth_user']['id'] ?? '-',
                $_SESSION['auth_user']['role'] ?? '-'
            ));
            \Flight::json(['error' => 'You do not have permission to perform this action.'], 403);
            return false;
        }

        return true;
    }
}
