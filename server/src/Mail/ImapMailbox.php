<?php

declare(strict_types=1);

namespace Malzimail\Mail;

/** The few IMAP4rev1 commands (RFC 3501) needed to empty a catch-all mailbox. */
final class ImapMailbox
{
    private int $counter = 0;

    private string $uidValidity = '0';

    private bool $hasMails = false;

    public function __construct(private readonly ImapConnection $connection)
    {
        if (!str_starts_with($this->connection->readLine(), '* OK')) {
            throw new ImapFailure('Mail server refused the connection.');
        }
    }

    public function open(string $user, #[\SensitiveParameter] string $password): void
    {
        // Literals carry any character, so no quoting rules and no command injection.
        $this->command('LOGIN', [$user, $password]);
        foreach ($this->command('SELECT INBOX')->lines as $line) {
            if (preg_match('/\[UIDVALIDITY (\d+)\]/', $line, $match) === 1) {
                $this->uidValidity = $match[1];
            }
            if (preg_match('/^\* (\d+) EXISTS/i', $line, $match) === 1) {
                $this->hasMails = (int) $match[1] > 0;
            }
        }
    }

    /**
     * Without regular expressions: they give up on very long lines. An answer that cannot be read
     * is a failure, never an empty mailbox.
     *
     * @return list<int>
     */
    public function uids(): array
    {
        $uids = [];
        $isAnswered = false;
        foreach ($this->command('UID SEARCH ALL')->lines as $line) {
            if (strncasecmp($line, '* SEARCH', 8) !== 0) {
                continue;
            }
            $isAnswered = true;
            foreach (explode(' ', substr($line, 8)) as $number) {
                if ($number !== '' && !ctype_digit($number)) {
                    throw new ImapFailure('Mail server sent an unreadable list of mails.');
                }
                if ($number !== '') {
                    $uids[] = (int) $number;
                }
            }
        }
        if (!$isAnswered && $this->hasMails) {
            throw new ImapFailure('Mail server sent no list of mails.');
        }

        return $uids;
    }

    /** @return int 0 when the mail is already gone */
    public function size(int $uid): int
    {
        $lines = $this->fetched($this->command("UID FETCH $uid (RFC822.SIZE)"));
        if ($lines === '') {
            return 0;
        }
        if (preg_match('/RFC822\.SIZE (\d+)/i', $lines, $match) !== 1) {
            throw new ImapFailure('Mail server sent an unreadable mail size.');
        }

        return (int) $match[1];
    }

    /** @return string|null null when the mail is already gone */
    public function raw(int $uid): ?string
    {
        $response = $this->command("UID FETCH $uid (BODY.PEEK[])");
        $lines = $this->fetched($response);
        if ($response->literals !== [] || $lines === '') {
            return $response->literals[0] ?? null;
        }
        if (preg_match('/BODY\[\] (""|NIL)/i', $lines) !== 1) {
            throw new ImapFailure('Mail server sent an unreadable mail.');
        }

        return '';
    }

    /** Only marks the mail; expunge() removes it. */
    public function markDeleted(int $uid): void
    {
        $this->command("UID STORE $uid +FLAGS.SILENT (\\Deleted)");
    }

    public function expunge(): void
    {
        $this->command('EXPUNGE');
    }

    /** Stays the same for a mail as long as it is in the mailbox. */
    public function sourceId(int $uid): string
    {
        return $this->uidValidity . ':' . $uid;
    }

    /** @return string the lines about a mail; a server may mix in news about other things */
    private function fetched(ImapResponse $response): string
    {
        return implode("\n", array_filter(
            $response->lines,
            fn (string $line): bool => preg_match('/^\* \d+ FETCH .*(RFC822\.SIZE|BODY\[)/i', $line) === 1,
        ));
    }

    /** @param list<string> $literals */
    private function command(string $command, array $literals = []): ImapResponse
    {
        $tag = 'M' . ++$this->counter;
        $line = "$tag $command";
        foreach ($literals as $literal) {
            $this->connection->write($line . ' {' . strlen($literal) . "}\r\n");
            $this->awaitContinuation($command);
            $line = $literal;
        }
        $this->connection->write($line . "\r\n");

        return $this->response($tag, $command);
    }

    private function awaitContinuation(string $command): void
    {
        do {
            $line = $this->connection->readLine();
        } while (str_starts_with($line, '* '));
        if (!str_starts_with($line, '+')) {
            throw new ImapFailure("Mail server rejected $command.");
        }
    }

    private function response(string $tag, string $command): ImapResponse
    {
        $lines = [];
        $literals = [];
        while (true) {
            $line = $this->connection->readLine();
            if (str_starts_with($line, $tag . ' ')) {
                if (!str_starts_with($line, $tag . ' OK')) {
                    throw new ImapFailure("Mail server rejected $command.");
                }
                return new ImapResponse($lines, $literals);
            }
            $lines[] = $line;
            if (preg_match('/\{(\d+)\}$/', $line, $match) === 1) {
                $literals[] = $this->connection->readBytes((int) $match[1]);
            }
        }
    }
}
