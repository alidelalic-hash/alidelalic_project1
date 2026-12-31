<?php

require_once __DIR__ . '/JwtService.php';
require_once __DIR__ . '/Logger.php';
require_once dirname(__DIR__) . '/rest/services/UserService.php';

class AuthMiddleware
{
    public static function requireAuthenticated()
    {
        $authorization = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($authorization === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    $authorization = $value;
                    break;
                }
            }
        }

        if ($authorization === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            foreach ($headers as $name => $value) {
                if (strcasecmp($name, 'Authorization') === 0) {
                    $authorization = $value;
                    break;
                }
            }
        }

        if (!preg_match('/\ABearer\s+([^\s]+)\z/i', trim($authorization), $matches)) {
            \Flight::json(['error' => 'Authentication required.'], 401);
            return false;
        }

        try {
            $user = JwtService::verify($matches[1]);
        } catch (Throwable $exception) {
            Logger::error('Authentication failed: ' . $exception->getMessage());
            \Flight::json(['error' => 'Invalid or expired token.'], 401);
            return false;
        }

        try {
            $databaseUser = (new UserService())->getById($user['id']);
        } catch (Throwable $exception) {
            Logger::error('User lookup failed during authentication: ' . $exception->getMessage());
            \Flight::json(['error' => 'Invalid or expired token.'], 401);
            return false;
        }

        if ($databaseUser === null) {
            Logger::error('Authentication failed: token user no longer exists.');
            \Flight::json(['error' => 'Invalid or expired token.'], 401);
            return false;
        }
        if ((int) ($databaseUser['is_banned'] ?? 0) === 1) {
            Logger::error('Authentication failed: account suspended.');
            \Flight::json(['error' => 'Account suspended.'], 403);
            return false;
        }

        $databaseRole = JwtService::normalizeRole($databaseUser['role'] ?? '');
        $_SESSION['auth_user'] = [
            'id' => (int) $databaseUser['id'],
            'role' => $databaseRole,
            'name' => (string) ($databaseUser['name'] ?? ''),
        ];
        return true;
    }
}
