<?php

declare(strict_types=1);

namespace Malzimail\Workshop;

use Malzimail\Database\Database;

final readonly class WorkshopRepository
{
    public function __construct(private Database $database)
    {
    }

    public function find(string $token): ?Workshop
    {
        $row = $this->database->row(
            'SELECT token, active_until, enabled, daily_gen_limit, daily_used_limit FROM workshops WHERE token = ?',
            [$token],
        );

        return $row === null ? null : new Workshop($row);
    }

    /** @return bool false when the token was already used */
    public function start(string $token, string $name, int $now): bool
    {
        return $this->database->insertUnique(
            'INSERT INTO workshops (token, name, active_until, created_at) VALUES (?, ?, ?, ?)',
            [$token, $name, Workshop::ALWAYS_ON_UNTIL, $now],
        );
    }

    /**
     * Starting and stopping exclude each other, also between simultaneous requests. The row only
     * serves as a lock; the database frees it at the end, even after a crash.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function exclusively(callable $work): mixed
    {
        return $this->database->transaction(function () use ($work): mixed {
            $this->database->execute(
                "INSERT INTO settings (name, value, updated_at) VALUES ('lock:workshop', '', 0)
                 ON DUPLICATE KEY UPDATE value = VALUES(value)",
            );

            return $work();
        });
    }

    public function stopAll(): void
    {
        $this->database->execute('UPDATE workshops SET active_until = 0');
    }
}
