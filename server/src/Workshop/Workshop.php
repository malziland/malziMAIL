<?php

declare(strict_types=1);

namespace Malzimail\Workshop;

final readonly class Workshop
{
    /** A started workshop runs until it is stopped (2100-01-01). */
    public const int ALWAYS_ON_UNTIL = 4_102_444_800_000;

    /** @param array<string, int|string|null> $row */
    public function __construct(private array $row)
    {
    }

    public function token(): string
    {
        return (string) $this->row['token'];
    }

    public function activeUntil(): int
    {
        return (int) $this->row['active_until'];
    }

    public function isEnabled(): bool
    {
        return (int) $this->row['enabled'] === 1;
    }

    public function isRunning(int $now): bool
    {
        return $this->isEnabled() && $this->activeUntil() > $now;
    }

    /** @return int 0 means: no limit */
    public function dailyCreateLimit(): int
    {
        return (int) $this->row['daily_gen_limit'];
    }

    /** @return int 0 means: no limit */
    public function dailyUseLimit(): int
    {
        return (int) $this->row['daily_used_limit'];
    }
}
