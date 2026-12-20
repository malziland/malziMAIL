<?php

declare(strict_types=1);

namespace Malzimail\Mail;

final readonly class ImapResponse
{
    /**
     * @param list<string> $lines
     * @param list<string> $literals
     */
    public function __construct(public array $lines, public array $literals)
    {
    }
}
