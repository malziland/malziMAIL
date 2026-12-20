<?php

declare(strict_types=1);

namespace Malzimail\Status;

final readonly class Problem
{
    public function __construct(public string $code, public int $at)
    {
    }
}
