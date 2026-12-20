<?php

declare(strict_types=1);

namespace Malzimail\Tests;

use Malzimail\Mail\ImapConnection;
use Malzimail\Mail\ImapFailure;

/** Small in-memory IMAP server that answers the commands malziMAIL uses. */
final class FakeImap implements ImapConnection
{
    private string $out = "* OK ready\r\n";

    private string $in = '';

    public bool $isDown = false;

    /** @var \Closure(int): void|null runs before a mail is handed out */
    public ?\Closure $onFetch = null;

    /** Replaces the whole answer to the search when set. */
    public ?string $searchAnswer = null;

    /** @var array<int, true> */
    private array $deleted = [];

    /** @param array<int, string> $mails uid => raw mail */
    public function __construct(public array $mails = [], private readonly string $password = 'se"cret\\')
    {
    }

    public function reconnect(): void
    {
        if ($this->isDown) {
            throw new ImapFailure('Mail server is not reachable.');
        }
        $this->out = "* OK ready\r\n";
        $this->in = '';
    }

    public function readLine(): string
    {
        $end = strpos($this->out, "\r\n");
        if ($end === false) {
            throw new ImapFailure('lost');
        }
        $line = substr($this->out, 0, $end);
        $this->out = substr($this->out, $end + 2);

        return $line;
    }

    public function readBytes(int $length): string
    {
        $data = substr($this->out, 0, $length);
        $this->out = substr($this->out, $length);

        return $data;
    }

    public function write(string $data): void
    {
        $this->in .= $data;
        if (preg_match('/\{(\d+)\}\r\n$/', $data) === 1) {
            $this->out .= "+ go\r\n";
            return;
        }
        $command = rtrim($this->in, "\r\n");
        $this->in = '';
        [$tag, $rest] = explode(' ', $command, 2);
        $this->out .= $this->answer($rest) . "$tag " . ($this->accepts($rest) ? 'OK' : 'NO') . " done\r\n";
    }

    private function accepts(string $command): bool
    {
        return !str_starts_with($command, 'LOGIN') || str_ends_with($command, "\r\n" . $this->password);
    }

    private function answer(string $command): string
    {
        if ($command === 'SELECT INBOX') {
            return "* 1 EXISTS\r\n* OK [UIDVALIDITY 77] ok\r\n";
        }
        if ($command === 'UID SEARCH ALL' && $this->searchAnswer !== null) {
            return $this->searchAnswer;
        }
        if ($command === 'UID SEARCH ALL') {
            return '* SEARCH' . implode('', array_map(fn (int $u) => " $u", array_keys($this->mails))) . "\r\n";
        }
        if ($command === 'EXPUNGE') {
            $this->mails = array_diff_key($this->mails, $this->deleted);
            return "* 1 EXPUNGE\r\n";
        }
        if (preg_match('/^UID (FETCH|STORE) (\d+) (.*)$/', $command, $match) !== 1) {
            return '';
        }
        $uid = (int) $match[2];
        if ($match[1] === 'STORE') {
            $this->deleted[$uid] = true;
            return '';
        }
        if ($match[3] !== '(RFC822.SIZE)' && $this->onFetch !== null) {
            ($this->onFetch)($uid);
        }
        $mail = $this->mails[$uid] ?? '';
        $size = strlen($mail);

        return $match[3] === '(RFC822.SIZE)'
            ? "* 1 FETCH (UID $uid RFC822.SIZE $size)\r\n"
            : "* 1 FETCH (UID $uid BODY[] {{$size}}\r\n$mail)\r\n";
    }
}
