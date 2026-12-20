<?php

declare(strict_types=1);

namespace Malzimail\Address;

use Malzimail\Database\Database;

/** All SQL for the addresses table. */
final readonly class AddressRepository
{
    public function __construct(private Database $database)
    {
    }

    /** @return bool false when the address was already issued */
    public function insert(string $address, int $now, int $expiresAt, string $workshopToken): bool
    {
        return $this->database->insertUnique(
            'INSERT INTO addresses (address, created_at, expires_at, workshop_token) VALUES (?, ?, ?, ?)',
            [$address, $now, $expiresAt, $workshopToken],
        );
    }

    /**
     * Only while the workshop is running. The lock makes a simultaneous stop wait, so it also ends
     * this address; a stop that came first is seen here.
     *
     * @return bool false when the address was already issued
     */
    public function issue(string $address, int $now, int $expiresAt, string $workshopToken): bool
    {
        $inserted = $this->database->insertedRows(
            'INSERT INTO addresses (address, created_at, expires_at, workshop_token)
             SELECT ?, ?, ?, token FROM workshops
             WHERE token = ? AND enabled = 1 AND active_until > ? LOCK IN SHARE MODE',
            [$address, $now, $expiresAt, $workshopToken, $now],
        );
        if ($inserted === 0) {
            throw new IssueRefused('workshop_inactive', 403);
        }

        return $inserted === 1;
    }

    public function find(string $address): ?Address
    {
        $row = $this->database->row(
            'SELECT address, created_at, expires_at, first_mail_at, workshop_token FROM addresses WHERE address = ?',
            [$address],
        );

        return $row === null ? null : Address::fromRow($row);
    }

    public function delete(string $address): void
    {
        $this->database->execute('DELETE FROM addresses WHERE address = ?', [$address]);
    }

    public function markFirstMail(string $address, int $now): void
    {
        $this->database->execute(
            'UPDATE addresses SET first_mail_at = ? WHERE address = ? AND first_mail_at IS NULL',
            [$now, $address],
        );
    }

    /** @return int Google accounts that exist or may exist */
    public function countGoogle(): int
    {
        return $this->database->number('SELECT COUNT(*) FROM addresses WHERE google_login IS NOT NULL');
    }

    /** @return int number of retired addresses */
    public function retireActive(int $now): int
    {
        return $this->database->execute('UPDATE addresses SET expires_at = 0 WHERE expires_at > ?', [$now]);
    }

    public function countCreatedSince(string $workshopToken, int $since): int
    {
        return $this->database->number(
            'SELECT COUNT(*) FROM addresses WHERE workshop_token = ? AND created_at >= ?',
            [$workshopToken, $since],
        );
    }

    public function countUsedSince(string $workshopToken, int $since): int
    {
        return $this->database->number(
            'SELECT COUNT(*) FROM addresses WHERE workshop_token = ? AND first_mail_at >= ?',
            [$workshopToken, $since],
        );
    }
}
