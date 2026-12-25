<?php

require_once __DIR__ . '/RouteHelper.php';
require_once __DIR__ . '/../services/CvService.php';

function registerCvRoutes($prefix)
{
    \Flight::route('GET ' . $prefix . '/cvs', fn() => RouteHelper::handle(function () {
        if (!RouteHelper::requireAuthenticated()) {
            return;
        }
        $service = new CvService();
        \Flight::json(['data' => $service->getAll()], 200);
    }));
    \Flight::route('GET ' . $prefix . '/cvs/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            RouteHelper::validateId($id);
            $service = new CvService();
            $record = $service->getById($id);
            \Flight::json(['data' => $record], $record === null ? 404 : 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/cvs', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            $service = new CvService();
            $data = RouteHelper::readJson();
            $user = $_SESSION['auth_user'];
            $data['created_by_user_Id'] = (int) $user['id'];
            \Flight::json(['data' => $service->create($data)], 201);
        }, 201);
    });
    \Flight::route('PUT ' . $prefix . '/cvs/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            RouteHelper::validateId($id);
            $service = new CvService();
            $existing = $service->getById($id);
            if ($existing === null) {
                \Flight::json(['error' => 'Record not found.'], 404);
                return;
            }
            if (!RouteHelper::requireOwnerOrAdmin($existing, 'created_by_user_Id')) {
                return;
            }
            $data = RouteHelper::readJson();
            $user = $_SESSION['auth_user'];
            if (($user['role'] ?? '') !== 'admin') {
                $data['created_by_user_Id'] = (int) $existing['created_by_user_Id'];
            }
            $record = $service->update($id, $data);
            \Flight::json(['data' => $record], $record === null ? 404 : 200);
        });
    });
    \Flight::route('DELETE ' . $prefix . '/cvs/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            RouteHelper::validateId($id);
            $service = new CvService();
            $existing = $service->getById($id);
            if ($existing === null) {
                \Flight::json(['error' => 'Record not found.'], 404);
                return;
            }
            if (!RouteHelper::requireOwnerOrAdmin($existing, 'created_by_user_Id')) {
                return;
            }
            $deleted = $service->delete($id);
            \Flight::json(['deleted' => $deleted], $deleted ? 200 : 404);
        });
    });
}
