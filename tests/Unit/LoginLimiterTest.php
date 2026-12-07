<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use TaskTrack\Support\LoginLimiter;

final class LoginLimiterTest extends TestCase
{
    public function testLimitSurvivesNewInstancesAndExpires(): void
    {
        $directory = sys_get_temp_dir() . '/tasktrack-limiter-' . bin2hex(random_bytes(8));
        $client = 'test-client';
        $now = 5000;
        $limiter = new LoginLimiter($directory);

        try {
            for ($attempt = 0; $attempt < LoginLimiter::LIMIT; $attempt++) {
                self::assertSame(0, $limiter->retryAfter($client, $now));
            }
            self::assertSame(LoginLimiter::WINDOW - 1, (new LoginLimiter($directory))->retryAfter($client, $now + 1));
            self::assertSame(0, $limiter->retryAfter($client, $now + LoginLimiter::WINDOW));
        } finally {
            $file = $directory . '/' . substr(hash('sha256', $client), 0, 2) . '.json';
            if (is_file($file)) {
                unlink($file);
                rmdir($directory);
            }
        }
    }
}
