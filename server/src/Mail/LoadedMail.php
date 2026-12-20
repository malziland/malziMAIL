<?php

declare(strict_types=1);

namespace Malzimail\Mail;

/** A mail that was read from the mailbox and is ready to be stored. */
final readonly class LoadedMail
{
    public function __construct(public string $sourceId, public Message $message, public StoredMeta $meta)
    {
    }
}
