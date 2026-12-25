<?php

require_once __DIR__ . '/RouteHelper.php';
require_once __DIR__ . '/../services/PostService.php';
require_once __DIR__ . '/../dao/Database.php';

function registerPostRoutes($prefix)
{
    \Flight::route('GET ' . $prefix . '/posts', fn() => RouteHelper::handle(function () {
        if (!RouteHelper::requireAuthenticated()) {
            return;
        }
        $service = new PostService();
        $posts = $service->getAll();
        if (($_SESSION['auth_user']['role'] ?? '') !== 'admin') {
            $actorId = (int) $_SESSION['auth_user']['id'];
            $posts = array_values(array_filter($posts, function ($post) use ($actorId) {
                return (int) $post['user_id'] === $actorId
                    || $post['status'] === 'published';
            }));
        }
        \Flight::json(['data' => $posts], 200);
    }));
    \Flight::route('GET ' . $prefix . '/posts/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            RouteHelper::validateId($id);
            $service = new PostService();
            $record = $service->getById($id);
            if ($record !== null
                && ($_SESSION['auth_user']['role'] ?? '') !== 'admin'
                && (int) $record['user_id'] !== (int) $_SESSION['auth_user']['id']
                && $record['status'] !== 'published') {
                $record = null;
            }
            \Flight::json(['data' => $record], $record === null ? 404 : 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/posts', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            $service = new PostService();
            $data = RouteHelper::readJson();
            $user = $_SESSION['auth_user'];
            $data['user_id'] = (int) $user['id'];
            if (($user['role'] ?? '') !== 'admin') {
                $service->assertCvOwnedBy($data['cv_id'] ?? null, $user['id']);
                unset($data['downloads'], $data['created_at']);
            }
            \Flight::json(['data' => $service->create($data)], 201);
        }, 201);
    });
    \Flight::route('PUT ' . $prefix . '/posts/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            RouteHelper::validateId($id);
            $service = new PostService();
            $existing = $service->getById($id);
            if ($existing === null) {
                \Flight::json(['error' => 'Record not found.'], 404);
                return;
            }
            if (!RouteHelper::requireOwnerOrAdmin($existing, 'user_id')) {
                return;
            }
            $data = RouteHelper::readJson();
            $user = $_SESSION['auth_user'];
            if (($user['role'] ?? '') !== 'admin') {
                $data['user_id'] = (int) $existing['user_id'];
                $service->assertCvOwnedBy($data['cv_id'] ?? null, $user['id']);
                unset($data['downloads'], $data['created_at']);
            }
            $record = $service->update($id, $data);
            \Flight::json(['data' => $record], $record === null ? 404 : 200);
        });
    });
    \Flight::route('DELETE ' . $prefix . '/posts/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            RouteHelper::validateId($id);
            $service = new PostService();
            $existing = $service->getById($id);
            if ($existing === null) {
                \Flight::json(['error' => 'Record not found.'], 404);
                return;
            }
            if (!RouteHelper::requireOwnerOrAdmin($existing, 'user_id')) {
                return;
            }
            $connection = Database::getConnection();
            $connection->beginTransaction();
            try {
                $findCv = $connection->prepare('SELECT `cv_id` FROM `posts` WHERE `id` = :id LIMIT 1');
                $findCv->execute(['id' => $id]);
                $postRow = $findCv->fetch();
                $deleted = $service->delete($id);
                if ($deleted && $postRow && $postRow['cv_id'] !== null) {
                    $updateCv = $connection->prepare(
                        'UPDATE `CVs` SET `status` = :status WHERE `id` = :id'
                    );
                    $updateCv->execute([
                        'status' => 'completed',
                        'id' => (int) $postRow['cv_id']
                    ]);
                }
                $connection->commit();
            } catch (Throwable $exception) {
                $connection->rollBack();
                throw $exception;
            }
            \Flight::json(['deleted' => $deleted], $deleted ? 200 : 404);
        });
    });
}
