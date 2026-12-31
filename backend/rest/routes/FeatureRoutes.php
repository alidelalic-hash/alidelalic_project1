<?php

require_once __DIR__ . '/RouteHelper.php';
require_once __DIR__ . '/../services/FeatureService.php';

function registerFeatureRoutes($prefix)
{
    \Flight::route('PUT ' . $prefix . '/admin/users/@id/ban', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAdmin()) return;
            RouteHelper::validateId($id);
            if ((int) $_SESSION['auth_user']['id'] === (int) $id) {
                \Flight::json(['error' => 'You cannot ban or unban your own account.'], 400);
                return;
            }
            $data = RouteHelper::readJson();
            if (!array_key_exists('banned', $data) || !is_bool($data['banned'])) {
                throw new InvalidArgumentException('banned must be true or false.');
            }
            $service = new FeatureService();
            $result = $service->setUserBanned((int) $id, $data['banned']);
            if ($result === null) {
                \Flight::json(['error' => 'User not found.'], 404);
                return;
            }
            \Flight::json(['data' => $result], 200);
        });
    });
    \Flight::route('PUT ' . $prefix . '/me/profile', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            \Flight::json(['data' => $service->updateProfile($_SESSION['auth_user'], RouteHelper::readJson())], 200);
        });
    });

    \Flight::route('GET ' . $prefix . '/users/search', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            \Flight::json(['data' => $service->searchUsers($_SESSION['auth_user'], $_GET['q'] ?? '')], 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/users/@id/profile', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            $profile = $service->getProfile((int) $id, $_SESSION['auth_user']);
            \Flight::json(['data' => $profile], $profile === null ? 404 : 200);
        });
    });

    \Flight::route('GET ' . $prefix . '/cvs', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            \Flight::json(['data' => $service->listCvs($_SESSION['auth_user'], $_GET['scope'] ?? '')], 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/cvs/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            $cv = $service->getCv((int) $id, $_SESSION['auth_user']);
            \Flight::json(['data' => $cv], $cv === null ? 404 : 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/cvs', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            \Flight::json(['data' => $service->createCv($_SESSION['auth_user'], RouteHelper::readJson())], 201);
        }, 201);
    });
    \Flight::route('PUT ' . $prefix . '/cvs/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $cv = $service->updateCv((int) $id, $_SESSION['auth_user'], RouteHelper::readJson());
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You do not have permission to modify this CV.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => $cv], $cv === null ? 404 : 200);
        });
    });
    \Flight::route('DELETE ' . $prefix . '/cvs/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $deleted = $service->deleteCv((int) $id, $_SESSION['auth_user']);
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You do not have permission to delete this CV.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => ['deleted' => $deleted]], $deleted ? 200 : 404);
        });
    });
    \Flight::route('POST ' . $prefix . '/cvs/@id/publish', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $post = $service->publishCv((int) $id, $_SESSION['auth_user'], RouteHelper::readJson());
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You do not have permission to publish this CV.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => $post], $post === null ? 404 : 200);
        });
    });
    \Flight::route('DELETE ' . $prefix . '/cvs/@id/publish', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $removed = $service->unpublishCv((int) $id, $_SESSION['auth_user']);
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You do not have permission to unpublish this CV.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => ['deleted' => $removed]], $removed ? 200 : 404);
        });
    });

    \Flight::route('GET ' . $prefix . '/feed', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $authorId = isset($_GET['author_id']) && $_GET['author_id'] !== '' ? (int) $_GET['author_id'] : null;
            $service = new FeatureService();
            \Flight::json(['data' => $service->getFeed($_SESSION['auth_user'], $_GET['page'] ?? 1, $authorId)], 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/posts/@id/detail', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            $post = $service->getPostDetail((int) $id, $_SESSION['auth_user']);
            \Flight::json(['data' => $post], $post === null ? 404 : 200);
        });
    });
    \Flight::route('PUT ' . $prefix . '/posts/@id/reaction', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $data = RouteHelper::readJson();
            $service = new FeatureService();
            $result = $service->setReaction((int) $id, $_SESSION['auth_user'], array_key_exists('type', $data) ? $data['type'] : null);
            \Flight::json(['data' => $result], $result === null ? 404 : 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/posts/@id/download', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            $result = $service->incrementDownload((int) $id, $_SESSION['auth_user']);
            \Flight::json(['data' => $result], $result === null ? 404 : 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/posts/@id/comments', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            $comments = $service->getComments((int) $id, $_SESSION['auth_user']);
            \Flight::json(['data' => $comments], $comments === null ? 404 : 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/posts/@id/comments', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            $comment = $service->addComment((int) $id, $_SESSION['auth_user'], RouteHelper::readJson());
            \Flight::json(['data' => $comment], $comment === null ? 404 : 201);
        }, 201);
    });
    \Flight::route('DELETE ' . $prefix . '/comments/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $deleted = $service->deleteComment((int) $id, $_SESSION['auth_user']);
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You do not have permission to delete this comment.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => ['deleted' => $deleted]], $deleted ? 200 : 404);
        });
    });

    \Flight::route('GET ' . $prefix . '/me/friends', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            \Flight::json(['data' => $service->getFriends($_SESSION['auth_user'])], 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/me/friends', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            $data = RouteHelper::readJson();
            $result = $service->addFriend($_SESSION['auth_user'], (int) ($data['user_id'] ?? 0));
            \Flight::json(['data' => $result], 201);
        }, 201);
    });
    \Flight::route('PUT ' . $prefix . '/me/friends/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $result = $service->updateFriend((int) $id, $_SESSION['auth_user'], RouteHelper::readJson());
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'Only the recipient can accept this request.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => $result], $result === null ? 404 : 200);
        });
    });
    \Flight::route('DELETE ' . $prefix . '/me/friends/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $deleted = $service->deleteFriend((int) $id, $_SESSION['auth_user']);
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You do not belong to this friendship.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => ['deleted' => $deleted]], $deleted ? 200 : 404);
        });
    });
    \Flight::route('POST ' . $prefix . '/cvs/@id/shares', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $data = RouteHelper::readJson();
            $service = new FeatureService();
            try {
                $result = $service->shareCv((int) $id, $_SESSION['auth_user'], (int) ($data['user_id'] ?? 0));
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'Only the CV owner or an admin can share this CV.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => $result], $result === null ? 404 : 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/me/shared-cvs', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            \Flight::json(['data' => $service->sharedCvs($_SESSION['auth_user'])], 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/reports', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) return;
            $service = new FeatureService();
            \Flight::json(['data' => $service->createReport($_SESSION['auth_user'], RouteHelper::readJson())], 200);
        });
    });
    \Flight::route('GET ' . $prefix . '/me/messages/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $messages = $service->getMessages($_SESSION['auth_user'], (int) $id);
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You must be friends to view messages.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => $messages], 200);
        });
    });
    \Flight::route('POST ' . $prefix . '/me/messages/@id', function ($id) {
        RouteHelper::handle(function () use ($id) {
            if (!RouteHelper::requireAuthenticated()) return;
            RouteHelper::validateId($id);
            $service = new FeatureService();
            try {
                $message = $service->sendMessage($_SESSION['auth_user'], (int) $id, RouteHelper::readJson());
            } catch (RuntimeException $exception) {
                if ((int) $exception->getCode() === 403) {
                    \Flight::json(['error' => 'You must be friends to send messages.'], 403);
                    return;
                }
                throw $exception;
            }
            \Flight::json(['data' => $message], 201);
        }, 201);
    });
}
