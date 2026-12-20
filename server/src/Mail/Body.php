<?php

declare(strict_types=1);

namespace Malzimail\Mail;

final readonly class Body
{
    public function __construct(public ?string $text, public ?string $html)
    {
    }
}
