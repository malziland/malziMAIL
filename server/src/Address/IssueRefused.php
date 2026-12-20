<?php

declare(strict_types=1);

namespace Malzimail\Address;

/** The participant gets no address; $reason is part of the JSON contract with app.js. */
final class IssueRefused extends \RuntimeException
{
    public function __construct(
        public readonly string $reason,
        public readonly int $status,
        public readonly ?int $limit = null,
    ) {
        parent::__construct($reason);
    }
}
