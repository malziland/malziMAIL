<?php

declare(strict_types=1);

namespace Malzimail\Support;

use Malzimail\Database\Database;

/**
 * Lets only one request at a time do a background job, and not too often. The
 * lease ends by itself, so a crashed request cannot block the job for good.
 */
final readonly class Lease
{
    public function __construct(private Database $database, private Clock $clock)
    {
    }

    public function acquire(string $job, int $durationMs): bool
    {
        $now = $this->clock->nowMs();
        $until = (string) ($now + $durationMs);
        $inserted = $this->database->insertUnique(
            'INSERT INTO settings (name, value, updated_at) VALUES (?, ?, ?)',
            ['lease:' . $job, $until, $now],
        );

        return $inserted || $this->database->execute(
            'UPDATE settings SET value = ?, updated_at = ? WHERE name = ? AND CAST(value AS SIGNED) <= ?',
            [$until, $now, 'lease:' . $job, $now],
        ) === 1;
    }

    /** Frees the job again after the given pause. */
    public function release(string $job, int $pauseMs): void
    {
        $now = $this->clock->nowMs();
        $this->database->execute(
            'UPDATE settings SET value = ?, updated_at = ? WHERE name = ?',
            [(string) ($now + $pauseMs), $now, 'lease:' . $job],
        );
    }
}
