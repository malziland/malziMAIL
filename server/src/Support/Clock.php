<?php

declare(strict_types=1);

namespace Malzimail\Support;

/** Current time in milliseconds. Tests replace it with a fixed clock. */
class Clock
{
    public function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    public function pause(int $milliseconds): void
    {
        usleep($milliseconds * 1000);
    }

    /** Start of the current UTC day in milliseconds. */
    public function startOfTodayMs(): int
    {
        $dayMs = 86_400_000;

        return intdiv($this->nowMs(), $dayMs) * $dayMs;
    }
}
