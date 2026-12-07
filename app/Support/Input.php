<?php

declare(strict_types=1);

namespace TaskTrack\Support;

final class Input
{
    public static function text($value): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }

        return preg_replace('/\A[\s\p{Z}]+|[\s\p{Z}]+\z/u', '', $value) ?? '';
    }

    public static function id($value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4294967295],
        ]) ?: null;
    }
}
