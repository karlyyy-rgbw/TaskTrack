<?php

declare(strict_types=1);

namespace TaskTrack\Models;

final class Assignment
{
    public const STATUSES = ['Pending', 'In Progress', 'Completed'];

    public static function isOverdue(string $dueDate, string $status, string $today): bool
    {
        return $dueDate < $today && $status !== 'Completed';
    }
}
