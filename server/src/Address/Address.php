<?php

declare(strict_types=1);

namespace Malzimail\Address;

/** One issued mailbox address. expiresAt = 0 means: ended by "stop workshop". */
final readonly class Address
{
    public function __construct(
        public string $address,
        public int $createdAt,
        public int $expiresAt,
        public ?string $workshopToken,
    ) {
    }

    /** @param array<string, int|string|null> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['address'],
            (int) $row['created_at'],
            (int) $row['expires_at'],
            $row['workshop_token'] === null ? null : (string) $row['workshop_token'],
        );
    }

    public function isActive(int $now): bool
    {
        return $this->expiresAt > $now;
    }

    public function wasReset(): bool
    {
        return $this->expiresAt === 0;
    }

    public function belongsTo(string $workshopToken): bool
    {
        return $workshopToken !== ''
            && $this->workshopToken !== null
            && hash_equals($this->workshopToken, $workshopToken);
    }
}
