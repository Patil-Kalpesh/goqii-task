<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Config\Router;
use App\Controllers\AiController;
use App\Controllers\AuthController;
use App\Controllers\TaskController;
use App\Controllers\UserController;
use App\Utils\Response;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$configuredOrigins = array_map('trim', explode(',', $_ENV['CORS_ALLOWED_ORIGIN'] ?? 'http://localhost:5173'));
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
$isLocalDevOrigin = (bool) preg_match('#^https?://(localhost|127\.0\.0\.1):\d+$#', $requestOrigin);

if (in_array($requestOrigin, $configuredOrigins, true) || $isLocalDevOrigin) {
    header("Access-Control-Allow-Origin: {$requestOrigin}");
} else {
    header("Access-Control-Allow-Origin: {$configuredOrigins[0]}");
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Credentials: true');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    Response::error('Internal server error', 500);
});

$router = new Router();

$auth = new AuthController();
$router->post('api/auth/register', fn ($u) => $auth->register());
$router->post('api/auth/login', fn ($u) => $auth->login());
$router->post('api/auth/logout', fn ($u) => $auth->logout(), ['auth' => true]);
$router->post('api/auth/forgot-password', fn ($u) => $auth->forgotPassword());
$router->post('api/auth/reset-password', fn ($u) => $auth->resetPassword());

$tasks = new TaskController();
$router->get('api/tasks', fn ($u) => $tasks->index($u), ['auth' => true]);
$router->post('api/tasks', fn ($u) => $tasks->store($u), ['auth' => true]);
$router->put('api/tasks/{id}', fn ($u, $id) => $tasks->update($u, (int) $id), ['auth' => true]);
$router->delete('api/tasks/{id}', fn ($u, $id) => $tasks->destroy($u, (int) $id), ['auth' => true]);

$users = new UserController();
$router->get('api/users', fn ($u) => $users->index($u), ['roles' => ['admin']]);

$ai = new AiController();
$router->post('api/ai/parse-task', fn ($u) => $ai->parseTask($u), ['auth' => true]);

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
