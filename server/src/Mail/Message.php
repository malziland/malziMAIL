<?php

declare(strict_types=1);

namespace Malzimail\Mail;

/** A parsed mail. The attachments are not kept. */
final readonly class Message
{
    /** @param list<non-empty-list<string>> $recipients one entry per header that names addresses, best one first */
    public function __construct(
        public array $recipients,
        public string $sender,
        public ?string $subject,
        public Body $body,
    ) {
    }
}
