<?php

declare(strict_types=1);

namespace TaskTrack\Repositories;

use TaskTrack\Support\Database;

final class UserRepository
{
    public function __construct(private Database $database)
    {
    }

    public function byEmail(string $email): ?array
    {
        $statement = $this->database->connection()->prepare(
            'SELECT id, name, password_hash FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);

        return $statement->fetch() ?: null;
    }

    public function insert(string $name, string $email, string $hash): void
    {
        $statement = $this->database->connection()->prepare(
            'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash)'
        );
        $statement->execute(['name' => $name, 'email' => $email, 'hash' => $hash]);
    }
}
