<?php

declare(strict_types=1);

namespace Malzimail\Google;

/** A Google account that belongs, or may belong, to one of our addresses. */
final readonly class Account
{
    /** How long Google may take until a new account is visible everywhere. */
    public const int SETTLE_MS = 3_600_000;

    private const int CLOCK_DIFFERENCE_MS = 300_000;

    /** @param int|null $unsettledSince time of the request when it is unknown whether the account exists */
    public function __construct(public string $address, public string $login, public ?int $unsettledSince)
    {
    }

    /** @return int an account that is older than this cannot be ours */
    public function notBefore(): int
    {
        return (int) $this->unsettledSince - self::CLOCK_DIFFERENCE_MS;
    }

    /** May "no such account" be believed? Shortly after an unclear request it can still turn up. */
    public function isSettled(int $now): bool
    {
        return $this->unsettledSince === null || $this->unsettledSince + self::SETTLE_MS <= $now;
    }
}
