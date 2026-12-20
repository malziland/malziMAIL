<?php

declare(strict_types=1);

namespace Malzimail\Google;

use Malzimail\Database\Database;

/** All SQL for the Google side of our addresses: which accounts may exist and have to be deleted. */
final readonly class AccountRegistry
{
    /** By then the request that was creating the account is over for certain. */
    private const int CREATION_MS = 180_000;

    /** The cleanup runs at least once a day, with two hours to spare. */
    private const int LATE_MS = 93_600_000;

    private const string SELECT = 'SELECT a.address, a.google_login, s.unsettled_since FROM addresses a
        LEFT JOIN google_account_states s ON s.address = a.address WHERE a.google_login IS NOT NULL';

    private const string ORDER = ' ORDER BY COALESCE(s.tried_at, 0), a.created_at LIMIT ?';

    public function __construct(private Database $database)
    {
    }

    /** Before the request to Google, so that no account can exist that we do not know of. */
    public function reserve(string $address, string $login, int $now): void
    {
        $this->database->transaction(function () use ($address, $login, $now): void {
            $this->database->execute('UPDATE addresses SET google_login = ? WHERE address = ?', [$login, $address]);
            $this->database->execute(
                'INSERT INTO google_account_states (address, unsettled_since) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE unsettled_since = VALUES(unsettled_since)',
                [$address, $now],
            );
        });
    }

    /** @return bool false when the address has ended in the meantime; the account has to go then */
    public function confirm(string $address, string $encryptedPassword, int $now): bool
    {
        return $this->database->transaction(function () use ($address, $encryptedPassword, $now): bool {
            $isActive = $this->database->execute(
                'UPDATE addresses SET google_password_enc = ?
                 WHERE address = ? AND google_login IS NOT NULL AND expires_at > ?',
                [$encryptedPassword, $address, $now],
            ) === 1;
            if ($isActive) {
                $this->forgetState($address);
            }

            return $isActive;
        });
    }

    /** There is no account of ours with this login (any more). */
    public function release(string $address): void
    {
        $this->database->transaction(function () use ($address): void {
            $this->database->execute(
                'UPDATE addresses SET google_login = NULL, google_password_enc = NULL WHERE address = ?',
                [$address],
            );
            $this->forgetState($address);
        });
    }

    public function markTried(string $address, int $now): void
    {
        $this->database->execute(
            'INSERT INTO google_account_states (address, tried_at) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE tried_at = VALUES(tried_at)',
            [$address, $now],
        );
    }

    /** @return list<Account> everything that is left, those not tried for the longest time first */
    public function all(): array
    {
        return $this->accounts(self::SELECT . self::ORDER, [PHP_INT_MAX]);
    }

    /**
     * Accounts of ended addresses and those whose creation stayed unclear.
     *
     * @return list<Account> those not tried for the longest time first, so that no account blocks the others
     */
    public function due(int $now, int $limit): array
    {
        return $this->accounts(
            self::SELECT . ' AND (a.expires_at <= ? OR s.unsettled_since <= ?)' . self::ORDER,
            [$now, $now - self::CREATION_MS, $limit],
        );
    }

    /** @return int accounts that should be gone: a deletion has failed or nobody has tried for a day */
    public function countOverdue(int $now): int
    {
        return $this->database->number(
            'SELECT COUNT(*) FROM addresses a LEFT JOIN google_account_states s ON s.address = a.address
             WHERE a.google_login IS NOT NULL
               AND (a.expires_at <= ? OR s.unsettled_since IS NOT NULL)
               AND (s.unsettled_since IS NULL OR s.unsettled_since <= ?)
               AND (s.tried_at > 0 OR a.expires_at BETWEEN 1 AND ? OR s.unsettled_since <= ?)',
            [$now, $now - Account::SETTLE_MS, $now - self::LATE_MS, $now - self::LATE_MS],
        );
    }

    private function forgetState(string $address): void
    {
        $this->database->execute('DELETE FROM google_account_states WHERE address = ?', [$address]);
    }

    /**
     * @param list<int|string|null> $values
     * @return list<Account>
     */
    private function accounts(string $sql, array $values): array
    {
        return array_map(fn (array $row): Account => new Account(
            (string) $row['address'],
            (string) $row['google_login'],
            $row['unsettled_since'] === null ? null : (int) $row['unsettled_since'],
        ), $this->database->rows($sql, $values));
    }
}
