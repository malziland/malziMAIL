<?php

declare(strict_types=1);

namespace Malzimail\Participant;

/** Ends a request with a JSON error; the codes are known to the participant page. */
final class ApiError extends \RuntimeException
{
    /** @param array<string, int> $extra */
    public function __construct(
        public readonly string $reason,
        public readonly int $status,
        public readonly array $extra = [],
    ) {
        parent::__construct($reason);
    }
}
