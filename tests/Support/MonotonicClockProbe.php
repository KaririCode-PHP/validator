<?php

declare(strict_types=1);

namespace KaririCode\Validator\Tests\Support;

/** Clock state for one isolated observer test process. */
final class MonotonicClockProbe
{
    private static int $now = 1_000_000_000;

    public static function read(): int
    {
        self::$now += 123_456_789;

        return self::$now;
    }
}
