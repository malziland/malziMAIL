<?php

declare(strict_types=1);

namespace Malzimail\Settings;

use Malzimail\Database\Database;
use Malzimail\Support\Clock;

/** Key/value settings that the operator manages in the admin area. */
final readonly class SettingsRepository
{
    private const int DEFAULT_TTL_HOURS = 48;

    public function __construct(private Database $database, private Clock $clock)
    {
    }

    /** @return string the stored value, or '' when it is missing */
    public function get(string $name): string
    {
        return (string) ($this->database->row('SELECT value FROM settings WHERE name = ?', [$name])['value'] ?? '');
    }

    public function set(string $name, string $value): void
    {
        $this->database->execute(
            'INSERT INTO settings (name, value, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = VALUES(updated_at)',
            [$name, $value, $this->clock->nowMs()],
        );
    }

    public function delete(string $name): void
    {
        $this->database->execute('DELETE FROM settings WHERE name = ?', [$name]);
    }

    /**
     * Counts an attempt in one statement, so that simultaneous requests cannot slip through.
     *
     * @return bool false when the limit was reached and the rest since the last counted attempt is not over
     */
    public function countUp(string $name, int $limit, int $restMs): bool
    {
        $now = $this->clock->nowMs();
        $isFirst = $this->database->insertUnique(
            "INSERT INTO settings (name, value, updated_at) VALUES (?, '1', ?)",
            [$name, $now],
        );

        return $isFirst || $this->database->execute(
            'UPDATE settings SET value = IF(CAST(value AS SIGNED) >= ?, 1, CAST(value AS SIGNED) + 1), updated_at = ?
             WHERE name = ? AND (CAST(value AS SIGNED) < ? OR updated_at <= ?)',
            [$limit, $now, $name, $limit, $now - $restMs],
        ) === 1;
    }

    /** The login throttle and the remembered answers contain personal data and must not be kept. */
    public function deleteTracesBefore(int $cutoff): void
    {
        $this->database->execute(
            "DELETE FROM settings WHERE (name LIKE 'loginguard:%' OR name LIKE 'attempt:%') AND updated_at < ?",
            [$cutoff],
        );
    }

    /** Remembered answers to address requests; with the end of the workshop they are of no use. */
    public function deleteAttempts(): void
    {
        $this->database->execute("DELETE FROM settings WHERE name LIKE 'attempt:%'");
    }

    /** Lifetime of addresses and mails; also the figure shown in the legal texts. */
    public function ttlHours(): int
    {
        $hours = (int) $this->get('address_ttl_hours');

        return $hours > 0 ? $hours : self::DEFAULT_TTL_HOURS;
    }
}
