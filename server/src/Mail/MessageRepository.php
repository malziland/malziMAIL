<?php

declare(strict_types=1);

namespace Malzimail\Mail;

use Malzimail\Database\Database;
use Malzimail\Security\Cipher;

/** All SQL for mails. Subject and bodies are encrypted at rest. */
final readonly class MessageRepository
{
    public function __construct(private Database $database, private Cipher $cipher)
    {
    }

    /** @return bool false when this mail was already stored for the address */
    public function store(string $sourceId, string $address, Message $message, StoredMeta $meta): bool
    {
        return $this->database->insertUnique(
            'INSERT INTO messages
               (source_id, to_addr, from_addr, subject, text_body, html_body, raw_size, received_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $sourceId,
                $address,
                $message->sender,
                $this->cipher->encrypt($message->subject),
                $this->cipher->encrypt($message->body->text),
                $this->cipher->encrypt($message->body->html),
                $meta->size,
                $meta->receivedAt,
            ],
        );
    }

    /** @return list<array<string, int|string|null>> newest first, without bodies */
    public function headers(string $address, int $limit): array
    {
        return $this->decrypted(
            'SELECT id, from_addr, subject, received_at FROM messages
             WHERE to_addr = ? ORDER BY received_at DESC, id DESC LIMIT ?',
            [$address, $limit],
        );
    }

    /** @return array<string, int|string|null>|null */
    public function find(int $id, string $address): ?array
    {
        return $this->decrypted(
            'SELECT id, from_addr, subject, text_body, html_body, received_at FROM messages
             WHERE id = ? AND to_addr = ?',
            [$id, $address],
        )[0] ?? null;
    }

    /** @return list<int> oldest first, for the export */
    public function ids(string $address, int $limit): array
    {
        return array_map(intval(...), array_column($this->database->rows(
            'SELECT id FROM messages WHERE to_addr = ? ORDER BY received_at, id LIMIT ?',
            [$address, $limit],
        ), 'id'));
    }

    /** @return array<string, int|string|null>|null everything that is stored about a mail, for the export */
    public function complete(int $id, string $address): ?array
    {
        return $this->decrypted(
            'SELECT id, from_addr, subject, text_body, html_body, raw_size, received_at FROM messages
             WHERE id = ? AND to_addr = ?',
            [$id, $address],
        )[0] ?? null;
    }

    /** Tries it with a tiny mail that nobody ever sees. */
    public function canStore(): bool
    {
        try {
            $this->database->transaction(function (): void {
                $this->store('probe', '', new Message([], '', 'x', new Body('x', 'x')), new StoredMeta(1, 0));
                $this->database->execute("DELETE FROM messages WHERE source_id = 'probe'");
            });

            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    /** Deletes mails of ended addresses and, as a backstop, everything that is too old. */
    public function deleteRetired(int $cutoff, int $now): int
    {
        return $this->database->execute(
            'DELETE FROM messages WHERE received_at < ?
             OR to_addr IN (SELECT address FROM addresses WHERE expires_at <= ?)',
            [$cutoff, $now],
        );
    }

    public function deleteAll(): void
    {
        $this->database->execute('DELETE FROM messages');
    }

    /** @return int 0 when no mail is stored */
    public function lastReceivedAt(): int
    {
        return $this->database->number('SELECT COALESCE(MAX(received_at), 0) FROM messages');
    }

    /**
     * @param list<int|string|null> $values
     * @return list<array<string, int|string|null>>
     */
    private function decrypted(string $sql, array $values): array
    {
        $rows = $this->database->rows($sql, $values);
        foreach ($rows as &$row) {
            foreach (['subject', 'text_body', 'html_body'] as $field) {
                if (is_string($row[$field] ?? null)) {
                    $row[$field] = $this->cipher->decrypt($row[$field]);
                }
            }
        }

        return $rows;
    }
}
