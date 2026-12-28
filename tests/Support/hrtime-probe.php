<?php

declare(strict_types=1);

namespace KaririCode\Validator\Core;

use KaririCode\Validator\Tests\Support\MonotonicClockProbe;

/**
 * Deterministic timestamps for the isolated observer unit test. The
 * fixture is never loaded in the main PHPUnit process or package runtime.
 */
function hrtime(bool $asNumber = false): int
{
    if (!$asNumber) {
        throw new \LogicException('The validator must request nanoseconds as a number.');
    }

    return MonotonicClockProbe::read();
}
