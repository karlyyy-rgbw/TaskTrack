<?php

declare(strict_types=1);

namespace TaskTrack\Middleware;

use TaskTrack\Support\Session;
use TaskTrack\Support\View;

final class RouteAccess
{
    public static function permits(bool $guest, string $method): bool
    {
        $user = Session::user();
        if ($guest && $user !== null) {
            View::redirect('dashboard');
            return false;
        }
        if (!$guest && $user === null) {
            View::redirect('login');
            return false;
        }
        if ($method === 'POST' && !Session::validCsrf($_POST['_csrf'] ?? null)) {
            View::error(403, 'This form has expired', 'Reload the page and submit the form again.');
            return false;
        }

        return true;
    }
}
