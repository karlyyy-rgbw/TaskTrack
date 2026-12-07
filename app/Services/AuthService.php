<?php

declare(strict_types=1);

namespace TaskTrack\Services;

use PDOException;
use TaskTrack\Repositories\UserRepository;

final class AuthService
{
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$bEdsejZOaVV4MmZjSU0uMQ$+VNu8z71meOkGll13NYLMKqi6wFO5lJkO9i9F4WKU4w';

    public function __construct(private UserRepository $users)
    {
    }

    public function register(array $values, string $password): bool
    {
        if ($this->users->byEmail($values['email']) !== null) {
            return false;
        }
        try {
            $this->users->insert($values['name'], $values['email'], password_hash($password, PASSWORD_ARGON2ID));
            return true;
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                return false;
            }
            throw $exception;
        }
    }

    public function authenticate(string $email, $password): ?array
    {
        if (!RegistrationInput::validEmail($email) || !RegistrationInput::validPassword($password)) {
            return null;
        }

        $user = $this->users->byEmail($email);
        $verified = password_verify($password, $user['password_hash'] ?? self::DUMMY_HASH);
        if ($user === null || !$verified) {
            return null;
        }

        return ['id' => (int) $user['id'], 'name' => $user['name']];
    }
}
