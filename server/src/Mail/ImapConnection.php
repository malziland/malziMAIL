<?php

declare(strict_types=1);

namespace Malzimail\Mail;

/** Byte stream to the IMAP server. Every method throws ImapFailure on a lost connection. */
interface ImapConnection
{
    /** @return string one line without the line break */
    public function readLine(): string;

    public function readBytes(int $length): string;

    public function write(string $data): void;
}
