<?php

declare(strict_types=1);

namespace Malzimail\Mail;

final readonly class StoredMeta
{
    public function __construct(public int $size, public int $receivedAt)
    {
    }
}
