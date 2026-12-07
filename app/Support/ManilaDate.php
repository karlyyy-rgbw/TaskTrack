<?php

declare(strict_types=1);

namespace TaskTrack\Support;

use DateTimeImmutable;
use DateTimeZone;

final class ManilaDate
{
    public const TIMEZONE = 'Asia/Manila';

    public static function today(?DateTimeImmutable $now = null): string
    {
        $now ??= new DateTimeImmutable();

        return $now->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d');
    }
}
