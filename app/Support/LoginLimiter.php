<?php

declare(strict_types=1);

namespace TaskTrack\Support;

use RuntimeException;

final class LoginLimiter
{
    public const LIMIT = 20;
    public const WINDOW = 600;

    public function __construct(private string $directory)
    {
    }

    public function retryAfter(string $client, ?int $now = null): int
    {
        $now ??= time();
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0770, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create login limiter directory.');
        }

        // A fixed number of shared files bounds the number of files on disk.
        $key = hash('sha256', $client);
        $file = fopen($this->directory . '/' . substr($key, 0, 2) . '.json', 'c+b');
        if ($file === false) {
            throw new RuntimeException('Unable to open login limiter.');
        }

        try {
            if (!flock($file, LOCK_EX)) {
                throw new RuntimeException('Unable to lock login limiter.');
            }
            $saved = stream_get_contents($file);
            $entries = $saved === '' ? [] : json_decode($saved, true, 512, JSON_THROW_ON_ERROR);
            $entries = array_filter($entries, static fn (array $entry): bool => $entry['until'] > $now);
            $entry = $entries[$key] ?? ['attempts' => 0, 'until' => $now + self::WINDOW];
            if ($entry['attempts'] >= self::LIMIT) {
                return $entry['until'] - $now;
            }

            $entry['attempts']++;
            $entries[$key] = $entry;
            $payload = json_encode($entries, JSON_THROW_ON_ERROR);
            rewind($file);
            if (fwrite($file, $payload) !== strlen($payload) || !ftruncate($file, strlen($payload)) || !fflush($file)) {
                throw new RuntimeException('Unable to save login limiter.');
            }

            return 0;
        } finally {
            fclose($file);
        }
    }
}
