<?php

require_once __DIR__ . '/RouteHelper.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/FeatureService.php';

function registerUserRoutes($prefix)
{
    \Flight::route('POST ' . $prefix . '/auth/register', function () {
        RouteHelper::handle(function () {
            $service = new UserService();
            $user = $service->register(RouteHelper::readJson());
            \Flight::json(['data' => $user], 201);
        }, 201);
    });
    \Flight::route('POST ' . $prefix . '/auth/login', function () {
        RouteHelper::handle(function () {
            $service = new UserService();
            $auth = $service->login(RouteHelper::readJson());
            \Flight::json(['data' => $auth], 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/auth/logout', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            \Flight::json(['data' => ['logged_out' => true]], 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/auth/me', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            $service = new FeatureService();
            $profile = $service->getProfile((int) $_SESSION['auth_user']['id'], $_SESSION['auth_user']);
            \Flight::json(['data' => $profile], 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/users', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAdmin()) {
                return;
            }
            $service = new UserService();
            $users = $service->getAll();
            foreach ($users as &$user) {
                $fullUser = (new FeatureService())->getProfile((int) $user['id'], $_SESSION['auth_user']);
                $user['is_banned'] = $fullUser['is_banned'] ?? false;
            }
            unset($user);
            \Flight::json(['data' => $users], 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/users/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            RouteHelper::validateId($id);
            $service = new UserService();
            $record = $service->getById($id);
            if ($record !== null && ($_SESSION['auth_user']['role'] ?? '') !== 'admin'
                && (int) $_SESSION['auth_user']['id'] !== (int) $id) {
                unset($record['email'], $record['phone']);
            }
            \Flight::json(['data' => $record], $record === null ? 404 : 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/users', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAdmin()) {
                return;
            }
            $service = new UserService();
            \Flight::json(['data' => $service->create(RouteHelper::readJson())], 201);
        }, 201);
    });
    \Flight::route('PUT ' . $prefix . '/users/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAdmin()) {
                return;
            }
            RouteHelper::validateId($id);
            $service = new UserService();
            $record = $service->update($id, RouteHelper::readJson());
            \Flight::json(['data' => $record], $record === null ? 404 : 200);
        });
    });
    \Flight::route('DELETE ' . $prefix . '/users/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAdmin()) {
                return;
            }
            RouteHelper::validateId($id);
            if ((int) $_SESSION['auth_user']['id'] === (int) $id) {
                \Flight::json(['error' => 'You cannot delete your own account.'], 400);
                return;
            }
            $service = new UserService();
            $deleted = $service->delete($id);
            \Flight::json(['deleted' => $deleted], $deleted ? 200 : 404);
        });
    });
}
