<?php

declare(strict_types=1);

namespace Malzimail\Google;

final class GoogleFailure extends \RuntimeException
{
    /**
     * @param string $step what failed; with status 0 there was no answer from Google
     * @param bool $isRepeated true when an earlier try may have worked, although Google reported a failure
     */
    public function __construct(
        string $step,
        public readonly int $status = 0,
        public readonly string $detail = '',
        private readonly bool $isRepeated = false,
    ) {
        parent::__construct($step, $status);
    }

    public function nameIsTaken(): bool
    {
        return $this->status === 409 && !$this->isRepeated;
    }

    /** The name is taken, possibly by the account that an earlier try has created. */
    public function mayBeOurs(): bool
    {
        return $this->status === 409 && $this->isRepeated;
    }

    /** The account with this name turned out to belong to somebody else. */
    public function asForeign(): self
    {
        return new self($this->getMessage(), $this->status, $this->detail);
    }

    /** Too many requests in a short time. Has nothing to do with the number of accounts. */
    public static function isTooFast(int $status, string $detail): bool
    {
        return $status === 429
            || ($status === 403 && preg_match('/rateLimitExceeded|quotaExceeded|dailyLimitExceeded/i', $detail) === 1);
    }

    public function accountLimitReached(): bool
    {
        return !self::isTooFast($this->status, $this->detail)
            && preg_match('/limit|seat|quota|maximum/i', $this->detail) === 1;
    }

    /** @return bool true when Google may have done what was asked, although there is no confirmation */
    public function isOutcomeUnknown(): bool
    {
        return $this->getMessage() === GoogleDirectory::CREATE
            && ($this->isRepeated || $this->status < 400 || $this->status >= 500 || $this->status === 408);
    }

    /** Short technical text for the log, without any names. */
    public function code(): string
    {
        $isRequest = in_array(
            $this->getMessage(),
            [GoogleApi::TOKEN, GoogleDirectory::CREATE, GoogleDirectory::FIND, GoogleDirectory::DELETE],
            true,
        );
        if (!$isRequest) {
            return $this->getMessage();
        }

        return $this->getMessage() . ' ' . match (true) {
            $this->status === 0 => 'no_answer',
            self::isTooFast($this->status, $this->detail) => 'too_fast',
            default => $this->status,
        };
    }
}
