<?php

require_once __DIR__ . '/RouteHelper.php';
require_once __DIR__ . '/../services/GitHubService.php';
require_once __DIR__ . '/../services/UserService.php';

function registerGitHubRoutes($prefix)
{
    \Flight::route('GET ' . $prefix . '/github/profile', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            $service = new GitHubService();
            \Flight::json(['data' => $service->getProfile($_GET['username'] ?? '')], 200);
        });
    });

    \Flight::route('GET ' . $prefix . '/github/repos', function () {
        RouteHelper::handle(function () {
            if (!RouteHelper::requireAuthenticated()) {
                return;
            }
            $service = new GitHubService();
            \Flight::json(['data' => $service->getRepositories($_GET['username'] ?? '')], 200);
        });
    });

    \Flight::route('GET ' . $prefix . '/auth/github', function () {
        RouteHelper::handle(function () {
            $service = new GitHubService();
            \Flight::redirect($service->getAuthorizationUrl(), 302);
        });
    });

    \Flight::route('GET ' . $prefix . '/auth/github/callback', function () {
        RouteHelper::handle(function () {
            $expectedState = (string) ($_SESSION['github_oauth_state'] ?? '');
            $receivedState = (string) ($_GET['state'] ?? '');
            if ($expectedState === '' || !hash_equals($expectedState, $receivedState)) {
                throw new InvalidArgumentException('Invalid GitHub OAuth state.');
            }
            unset($_SESSION['github_oauth_state']);
            if (isset($_GET['error'])) {
                throw new InvalidArgumentException('GitHub authorization was cancelled.');
            }
            $code = (string) ($_GET['code'] ?? '');
            if ($code === '') {
                throw new InvalidArgumentException('GitHub authorization code is missing.');
            }

            $service = new GitHubService();
            $auth = (new UserService())->loginWithGitHub($service->exchangeCode($code));
            $token = json_encode($auth['token']);
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            $backendPosition = stripos($requestUri, '/backend/');
            $projectRoot = $backendPosition === false
                ? ''
                : substr($requestUri, 0, $backendPosition);
            $frontendUrl = $scheme . '://' . $host . $projectRoot . '/frontend/index.html';
            header('Content-Type: text/html; charset=utf-8');
            echo '<!doctype html><html><body><script>'
                . 'localStorage.setItem("cver-jwt", ' . $token . ');'
                . 'localStorage.setItem("cver-current-user", JSON.stringify('
                . json_encode($auth['user'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
                . '));'
                . 'window.location.replace(' . json_encode($frontendUrl) . ' + "#/main");'
                . '</script></body></html>';
        });
    });
}
