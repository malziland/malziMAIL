<?php

declare(strict_types=1);

namespace Malzimail\Mail;

/** IMAP over TLS (port 993) with certificate and host name verification. */
final class TlsImapConnection implements ImapConnection
{
    private const int TIMEOUT_SECONDS = 15;
    /** The list of a very full mailbox is one single line. */
    private const int MAX_LINE_BYTES = 16_777_216;

    /** @var resource */
    private $stream;

    public function __construct(string $host)
    {
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $stream = @stream_socket_client(
            'tls://' . $host . ':993',
            $code,
            $reason,
            self::TIMEOUT_SECONDS,
            STREAM_CLIENT_CONNECT,
            $context,
        );
        if ($stream === false) {
            throw new ImapFailure('Mail server is not reachable.');
        }
        stream_set_timeout($stream, self::TIMEOUT_SECONDS);
        $this->stream = $stream;
    }

    public function __destruct()
    {
        fclose($this->stream);
    }

    public function readLine(): string
    {
        $line = fgets($this->stream, self::MAX_LINE_BYTES);
        if ($line === false || !str_ends_with($line, "\n")) {
            throw new ImapFailure('Connection to the mail server was lost.');
        }

        return rtrim($line, "\r\n");
    }

    public function readBytes(int $length): string
    {
        $data = $length > 0 ? stream_get_contents($this->stream, $length) : '';
        if ($data === false || strlen($data) !== $length) {
            throw new ImapFailure('Connection to the mail server was lost.');
        }

        return $data;
    }

    public function write(string $data): void
    {
        while ($data !== '') {
            $written = fwrite($this->stream, $data);
            if ($written === false || $written === 0) {
                throw new ImapFailure('Connection to the mail server was lost.');
            }
            $data = substr($data, $written);
        }
    }
}
