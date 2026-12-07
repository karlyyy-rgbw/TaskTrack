<?php

declare(strict_types=1);

namespace TaskTrack\Services;

use TaskTrack\Models\Assignment;
use TaskTrack\Support\Input;

final class AssignmentInput
{
    public const EMPTY = ['title' => '', 'subject' => '', 'description' => '', 'due_date' => '', 'status' => 'Pending'];

    public static function validate(array $input): array
    {
        $values = [];
        foreach (array_keys(self::EMPTY) as $field) {
            $values[$field] = Input::text($input[$field] ?? null);
        }
        $errors = [];

        if ($values['title'] === '' || mb_strlen($values['title'], 'UTF-8') > 150) {
            $errors['title'] = 'Enter a title using 1 to 150 characters.';
        }
        if ($values['subject'] === '' || mb_strlen($values['subject'], 'UTF-8') > 100) {
            $errors['subject'] = 'Enter a subject using 1 to 100 characters.';
        }
        if (mb_strlen($values['description'], 'UTF-8') > 2000) {
            $errors['description'] = 'Keep the description to 2,000 characters or fewer.';
        }
        if (!self::validDate($values['due_date'])) {
            $errors['due_date'] = 'Enter a valid due date.';
        }
        if (!in_array($values['status'], Assignment::STATUSES, true)) {
            $errors['status'] = 'Choose Pending, In Progress, or Completed.';
        }

        return [$values, $errors];
    }

    public static function filters(array $input): array
    {
        $subject = Input::text($input['subject'] ?? null);
        $status = Input::text($input['status'] ?? null);

        return [
            'subject' => mb_strlen($subject, 'UTF-8') <= 100 ? $subject : '',
            'status' => in_array($status, Assignment::STATUSES, true) ? $status : '',
        ];
    }

    private static function validDate(string $value): bool
    {
        return preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }
}
