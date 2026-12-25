<?php

header('Content-Type: application/json; charset=utf-8');
$allowedOrigins = [
    'http://localhost',
    'http://127.0.0.1',
];
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
$originParts = parse_url($requestOrigin);
$originHost = $originParts['host'] ?? '';
$originScheme = $originParts['scheme'] ?? '';
if ($originScheme !== '' && $originHost !== '') {
    $normalizedOrigin = $originScheme . '://' . $originHost;
    if (isset($originParts['port'])) {
        $normalizedOrigin .= ':' . $originParts['port'];
    }
    if (in_array($normalizedOrigin, $allowedOrigins, true)
        || str_starts_with($normalizedOrigin, 'http://localhost:')
        || str_starts_with($normalizedOrigin, 'http://127.0.0.1:')) {
        header('Access-Control-Allow-Origin: ' . $normalizedOrigin);
    }
}
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Credentials: true');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';
require_once __DIR__ . '/middleware/RequestLoggingMiddleware.php';
require_once __DIR__ . '/middleware/ErrorHandlingMiddleware.php';

require_once __DIR__ . '/rest/routes/UserRoutes.php';
require_once __DIR__ . '/rest/routes/FriendshipRoutes.php';
require_once __DIR__ . '/rest/routes/PostRoutes.php';
require_once __DIR__ . '/rest/routes/TemplateRoutes.php';
require_once __DIR__ . '/rest/routes/StyleRoutes.php';
require_once __DIR__ . '/rest/routes/CvRoutes.php';
require_once __DIR__ . '/rest/routes/TemplateStyleRoutes.php';
require_once __DIR__ . '/rest/routes/GitHubRoutes.php';
require_once __DIR__ . '/rest/routes/FeatureRoutes.php';

foreach (['/api/v1', '/api'] as $prefix) {
    registerFeatureRoutes($prefix);
    registerUserRoutes($prefix);
    registerFriendshipRoutes($prefix);
    registerPostRoutes($prefix);
    registerTemplateRoutes($prefix);
    registerStyleRoutes($prefix);
    registerTemplateStyleRoutes($prefix);
    registerGitHubRoutes($prefix);
}

\Flight::map('notFound', function () {
    \Flight::json(['error' => 'Endpoint not found.'], 404);
});

\Flight::map('error', function (Throwable $exception) {
    ErrorHandlingMiddleware::handle($exception);
});

Flight::start();