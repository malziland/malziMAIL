<?php

declare(strict_types=1);

namespace Malzimail\Google;

final readonly class RemovalResult
{
    /** @param bool $hasAsked false when there was nothing to do, so nothing is known about Google */
    public function __construct(
        public int $deleted,
        public int $failed,
        public bool $unreachable,
        public bool $hasAsked = true,
    ) {
    }
}
