<?php

declare(strict_types=1);

namespace TaskTrack\Services;

use TaskTrack\Support\Input;

final class RegistrationInput
{
    public static function email($value): string
    {
        return strtolower(Input::text($value));
    }

    public static function validEmail(string $email): bool
    {
        return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validPassword($password): bool
    {
        if (!is_string($password) || strlen($password) > 512 || str_contains($password, "\0")
            || !mb_check_encoding($password, 'UTF-8')) {
            return false;
        }

        $length = mb_strlen($password, 'UTF-8');
        return $length >= 12 && $length <= 128;
    }

    public static function validate(array $input): array
    {
        $values = ['name' => Input::text($input['name'] ?? null), 'email' => self::email($input['email'] ?? null)];
        $password = $input['password'] ?? null;
        $confirmation = $input['confirmation'] ?? null;
        $errors = [];

        if ($values['name'] === '' || mb_strlen($values['name'], 'UTF-8') > 100) {
            $errors['name'] = 'Enter your name using 1 to 100 characters.';
        }
        if (!self::validEmail($values['email'])) {
            $errors['email'] = 'Enter a valid email address using up to 254 characters.';
        }
        if (!self::validPassword($password)) {
            $errors['password'] = 'Use 12 to 128 characters for your password.';
        }
        if (!is_string($confirmation) || $confirmation === '' || $confirmation !== $password) {
            $errors['confirmation'] = 'Enter the same password again.';
        }

        return [$values, $errors];
    }
}
