<?php

declare(strict_types=1);

namespace Malzimail\Mail;

/** Opens connections; tests replace it. */
class ImapConnector
{
    public function connect(string $host): ImapConnection
    {
        return new TlsImapConnection($host);
    }
}
