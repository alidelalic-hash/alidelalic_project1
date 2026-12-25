<?php

require_once dirname(__DIR__, 2) . '/middleware/RequestLoggingMiddleware.php';
require_once dirname(__DIR__, 2) . '/middleware/RoleMiddleware.php';
require_once dirname(__DIR__, 2) . '/middleware/AuthMiddleware.php';

class RouteHelper
{
    public static function validateId($id)
    {
        if (filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new InvalidArgumentException('Invalid record ID.');
        }
    }

    public static function readJson()
    {
        $rawBody = file_get_contents('php://input');
        if ($rawBody === '' || $rawBody === false) {
            return [];
        }

        $data = json_decode($rawBody, true);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException('Request body must be valid JSON.');
        }

        return $data;
    }

    public static function requireAuthenticated()
    {
        return AuthMiddleware::requireAuthenticated();
    }

    public static function requireAdmin()
    {
        return RoleMiddleware::requireAdmin();
    }

    public static function requireOwnerOrAdmin($record, $ownerField)
    {
        if (!AuthMiddleware::requireAuthenticated()) {
            return false;
        }
        $user = $_SESSION['auth_user'] ?? null;
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }
        if (!is_array($record) || !isset($record[$ownerField])) {
            return false;
        }
        if ((int) $record[$ownerField] !== (int) ($user['id'] ?? 0)) {
            \Flight::json(['error' => 'You do not have permission to modify this record.'], 403);
            return false;
        }
        return true;
    }

    public static function handle(callable $action, $successStatus = 200)
    {
        try {
            $action();
            $status = http_response_code();
            if ($status === 200 && $successStatus !== 200) {
                $status = $successStatus;
            }
            RequestLoggingMiddleware::logResponse($status);
        } catch (GitHubNotFoundException $exception) {
            RequestLoggingMiddleware::logError($exception, 404);
            \Flight::json(['error' => $exception->getMessage()], 404);
        } catch (InvalidArgumentException $exception) {
            RequestLoggingMiddleware::logError($exception, 400);
            \Flight::json([
                'error' => $exception->getMessage()
            ], 400);
        } catch (Throwable $exception) {
            RequestLoggingMiddleware::logError($exception, 500);
            if (in_array((int) $exception->getCode(), [403, 429, 502], true)) {
                \Flight::json([
                    'error' => $exception->getMessage()
                ], (int) $exception->getCode());
                return;
            }
            \Flight::json([
                'error' => 'Internal server error.'
            ], 500);
        }
    }
}
