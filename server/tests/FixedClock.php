<?php

declare(strict_types=1);

namespace Malzimail\Tests;

use Malzimail\Support\Clock;

final class FixedClock extends Clock
{
    public function __construct(public int $now = 1_800_000_000_000)
    {
    }

    public function nowMs(): int
    {
        return $this->now;
    }

    public function pause(int $milliseconds): void
    {
        $this->now += $milliseconds;
    }
}
