<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use Malzimail\Database\Database;
use Malzimail\Settings\SettingsRepository;
use Malzimail\Support\Clock;

/**
 * Counts how often a mail was tried. The attempt is stored before it starts, because running
 * out of memory or time ends the program without any chance to store it afterwards. A count of 0
 * means: nothing is wrong with the mail, it waits because the database or the connection failed.
 * The number only decides about the pause. Whether a crash was the fault of the mail cannot be
 * known, so a mail is not given up before its address has ended and nobody could read it any more.
 */
final readonly class MailAttempts
{
    private const int MINUTE_MS = 60_000;
    private const int HOUR_MS = 3_600_000;
    private const int FORGET_MS = 604_800_000;

    /** Longer than a job may block the others after a crash (see MailSync). */
    private const int HOLD_MS = 120_000;

    public function __construct(
        private Database $database,
        private SettingsRepository $settings,
        private Clock $clock,
    ) {
    }

    /** @return array<string, int> source id => earliest time of the next attempt */
    public function waiting(): array
    {
        $next = [];
        foreach ($this->database->rows('SELECT source_id, attempts, last_at FROM mail_attempts') as $row) {
            $next[(string) $row['source_id']] = (int) $row['last_at'] + self::pauseMs((int) $row['attempts']);
        }

        return $next;
    }

    /** @return bool false when the mail has failed until nobody was left who could read it */
    public function begin(string $sourceId): bool
    {
        $sql = 'SELECT COUNT(*) FROM mail_attempts WHERE source_id = ? AND attempts > 0
                AND (first_at <= ? OR NOT EXISTS (SELECT 1 FROM workshops WHERE active_until > ?))';
        $now = $this->clock->nowMs();
        $ended = $now - $this->settings->ttlHours() * self::HOUR_MS;
        if ($this->database->number($sql, [$sourceId, $ended, $now]) > 0) {
            return false;
        }
        $this->fail($sourceId);

        return true;
    }

    public function fail(string $sourceId): void
    {
        $this->database->execute(
            'INSERT INTO mail_attempts (source_id, attempts, first_at, last_at) VALUES (?, 1, ?, ?)
             ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_at = VALUES(last_at)',
            [$sourceId, $this->clock->nowMs(), $this->clock->nowMs()],
        );
    }

    /** @return bool true when the attempt that is under way is not the first one */
    public function isRetry(string $sourceId): bool
    {
        $sql = 'SELECT COUNT(*) FROM mail_attempts WHERE source_id = ? AND first_at < last_at';

        return $this->database->number($sql, [$sourceId]) > 0;
    }

    /** The attempt that has just begun does not count any more. */
    public function takeBack(string $sourceId): void
    {
        $this->database->execute(
            'UPDATE mail_attempts SET attempts = attempts - 1 WHERE source_id = ? AND attempts > 0',
            [$sourceId],
        );
    }

    /** The mail is fine, only the circumstances are not. It is never given up for that. */
    public function hold(string $sourceId): void
    {
        $this->database->execute('UPDATE mail_attempts SET attempts = 0 WHERE source_id = ?', [$sourceId]);
    }

    /** @return int mails that wait because of the database or the connection */
    public function countHeld(): int
    {
        return $this->database->number('SELECT COUNT(*) FROM mail_attempts WHERE attempts = 0');
    }

    /** @return int mails that have failed; the one that is being worked on right now is not meant */
    public function countStuck(): int
    {
        return $this->database->number(
            'SELECT COUNT(*) FROM mail_attempts WHERE attempts > 1 OR last_at <= ?',
            [$this->clock->nowMs() - self::MINUTE_MS],
        );
    }

    public function clear(string $sourceId): void
    {
        $this->database->execute('DELETE FROM mail_attempts WHERE source_id = ?', [$sourceId]);
    }

    /** @return int mails in the catch-all mailbox that could not be processed so far */
    public function count(): int
    {
        return $this->database->number('SELECT COUNT(*) FROM mail_attempts');
    }

    /** Mails that somebody removed from the mailbox leave their row behind. */
    public function deleteOld(): void
    {
        $this->database->execute(
            'DELETE FROM mail_attempts WHERE last_at < ?',
            [$this->clock->nowMs() - self::FORGET_MS],
        );
    }

    /** 0, 1, 3, 7, 15, 31, 60, 60 … minutes after the first, second, … failure. */
    private static function pauseMs(int $attempts): int
    {
        return $attempts === 0 ? self::HOLD_MS : min(2 ** (min($attempts, 10) - 1) - 1, 60) * self::MINUTE_MS;
    }
}
