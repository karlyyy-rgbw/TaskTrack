<?php

declare(strict_types=1);

namespace TaskTrack\Support;

use DateTimeImmutable;

final class View
{
    public static function basePath(): string
    {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $lastSlash = strrpos($script, '/');
        $directory = $lastSlash === false ? '' : trim(substr($script, 0, $lastSlash), '/');

        return $directory === '' ? '' : '/' . $directory;
    }

    public static function url(string $route, array $parameters = []): string
    {
        return self::basePath() . '/index.php?' . http_build_query(['page' => $route] + $parameters, '', '&', PHP_QUERY_RFC3986);
    }

    public static function asset(string $path): string
    {
        return self::basePath() . '/assets/' . $path;
    }

    public static function escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function date(string $value, string $format = 'M j, Y'): string
    {
        return (new DateTimeImmutable($value))->format($format);
    }

    public static function fieldAttributes(string $field, array $errors, ?string $hint = null): string
    {
        $descriptions = [];
        $attributes = '';
        if (isset($errors[$field])) {
            $attributes .= ' aria-invalid="true"';
            $descriptions[] = $field . '-error';
        }
        if ($hint !== null) {
            $descriptions[] = $hint;
        }
        if ($descriptions !== []) {
            $attributes .= ' aria-describedby="' . self::escape(implode(' ', $descriptions)) . '"';
        }

        return $attributes;
    }

    public static function render(string $view, string $title, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $directory = dirname(__DIR__, 2) . '/resources/views';
        $bodyView = $directory . '/' . $view . '.php';
        $user = Session::user();
        $route = $_GET['page'] ?? '';
        $flash = $status < 400 ? Session::takeFlash() : null;
        extract($data, EXTR_SKIP);
        require $directory . '/layout.php';
    }

    public static function redirect(string $route, array $parameters = []): void
    {
        header('Location: ' . self::url($route, $parameters), true, 303);
    }

    public static function error(int $status, string $heading, string $message): void
    {
        self::render('error', $heading, compact('heading', 'message', 'status'), $status);
    }
}
