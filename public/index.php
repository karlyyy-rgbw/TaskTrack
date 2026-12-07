<?php

declare(strict_types=1);

use TaskTrack\Controllers\AssignmentController;
use TaskTrack\Controllers\AuthController;
use TaskTrack\Middleware\RouteAccess;
use TaskTrack\Repositories\AssignmentRepository;
use TaskTrack\Repositories\UserRepository;
use TaskTrack\Services\AuthService;
use TaskTrack\Support\Config;
use TaskTrack\Support\Database;
use TaskTrack\Support\LoginLimiter;
use TaskTrack\Support\ManilaDate;
use TaskTrack\Support\Session;
use TaskTrack\Support\View;

require dirname(__DIR__) . '/autoload.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set(ManilaDate::TIMEZONE);

header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

try {
    $config = Config::load();
    if (!$config['on_render']) {
        $logDirectory = $config['storage_path'] . '/logs';
        if (is_dir($logDirectory) || @mkdir($logDirectory, 0770, true)) {
            ini_set('error_log', $logDirectory . '/application.log');
        }
    }

    // Render redirects public HTTP to HTTPS before forwarding the request to Apache.
    $https = $config['on_render'] || (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off');
    if ($config['require_https'] && !$https) {
        View::error(403, 'Secure connection required', 'Open TaskTrack using its HTTPS address.');
        return;
    }
    Session::start($https, View::basePath() . '/');
    header('Cache-Control: private, no-store');

    $route = $_GET['page'] ?? (Session::user() === null ? 'login' : 'dashboard');
    $method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
    $database = new Database($config['database']);
    $auth = new AuthController(new AuthService(new UserRepository($database)), new LoginLimiter($config['storage_path'] . '/login'));
    $assignments = new AssignmentController(new AssignmentRepository($database));

    $routes = [
        'login' => ['guest' => true, 'GET' => [$auth, 'loginForm'], 'POST' => [$auth, 'login']],
        'register' => ['guest' => true, 'GET' => [$auth, 'registrationForm'], 'POST' => [$auth, 'register']],
        'logout' => ['POST' => [$auth, 'logout']],
        'dashboard' => ['GET' => [$assignments, 'dashboard']],
        'assignments' => ['GET' => [$assignments, 'index']],
        'assignment' => ['GET' => [$assignments, 'detail']],
        'add' => ['GET' => [$assignments, 'createForm'], 'POST' => [$assignments, 'create']],
        'edit' => ['GET' => [$assignments, 'editForm'], 'POST' => [$assignments, 'update']],
        'delete' => ['GET' => [$assignments, 'deleteForm'], 'POST' => [$assignments, 'delete']],
    ];

    if (!is_string($route) || !isset($routes[$route])) {
        View::error(404, 'Page unavailable', 'Return to TaskTrack to continue.');
        return;
    }
    $entry = $routes[$route];
    $handler = $entry[$method] ?? null;
    if ($handler === null) {
        $allowed = array_keys(array_diff_key($entry, ['guest' => true]));
        if (in_array('GET', $allowed, true)) {
            $allowed[] = 'HEAD';
        }
        header('Allow: ' . implode(', ', $allowed));
        View::error(405, 'Action unavailable', 'Use the controls in TaskTrack to submit this action.');
        return;
    }
    if (RouteAccess::permits($entry['guest'] ?? false, $method)) {
        $handler();
    }
} catch (Throwable $exception) {
    error_log(sprintf(
        '%s code=%s driver=%s at %s:%d',
        get_class($exception),
        $exception->getCode(),
        $exception instanceof PDOException ? ($exception->errorInfo[1] ?? '-') : '-',
        $exception->getFile(),
        $exception->getLine()
    ));
    if ($exception instanceof PDOException) {
        View::error(503, 'TaskTrack is temporarily unavailable', 'Check back in a moment and try again.');
    } else {
        View::error(500, 'Something went wrong', 'Return to TaskTrack and try again.');
    }
}
