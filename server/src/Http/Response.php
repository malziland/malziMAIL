<?php

declare(strict_types=1);

namespace Malzimail\Http;

final class Response
{
    private const int PIECE_BYTES = 65_536;

    /** @var resource|null sent after the body, for content that is too large to keep in memory */
    public private(set) mixed $file = null;

    /**
     * @param array<string, string> $headers lower case names
     * @param list<string> $cookies complete Set-Cookie values
     */
    public function __construct(
        public readonly string $body,
        public readonly int $status = 200,
        public readonly array $headers = [],
        public readonly array $cookies = [],
    ) {
    }

    /** @param array<mixed> $data */
    public static function json(array $data, int $status = 200): self
    {
        return new self(
            json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['content-type' => 'application/json; charset=utf-8'],
        );
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['content-type' => 'text/html; charset=utf-8']);
    }

    public static function text(string $body, int $status): self
    {
        return new self($body, $status, ['content-type' => 'text/plain; charset=utf-8']);
    }

    public static function redirect(string $location, int $status = 303): self
    {
        return new self('', $status, ['location' => $location]);
    }

    /** @param array<string, string> $headers */
    public function withHeaders(array $headers): self
    {
        return clone($this, ['headers' => [...$this->headers, ...$headers]]);
    }

    /** @param resource $file */
    public function withFile(mixed $file): self
    {
        $copy = clone $this;
        $copy->file = $file;

        return $copy;
    }

    /** An empty value deletes the cookie. */
    public function withCookie(string $name, string $value, int $maxAge): self
    {
        $age = $value === '' ? 0 : $maxAge;
        $cookie = $name . '=' . rawurlencode($value) . "; Path=/; Max-Age=$age; HttpOnly; Secure; SameSite=Lax";

        return clone($this, ['cookies' => [...$this->cookies, $cookie]]);
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        foreach ($this->cookies as $cookie) {
            header('set-cookie: ' . $cookie, false);
        }
        // Lets the browser finish while the background work is still running.
        $fileSize = $this->file === null ? 0 : (fstat($this->file)['size'] ?? 0);
        header('content-length: ' . (strlen($this->body) + $fileSize));
        echo $this->body;
        if ($this->file !== null) {
            rewind($this->file);
            // Not at once: that would put the whole file into the output buffer, and so into memory.
            while (!feof($this->file)) {
                echo fread($this->file, self::PIECE_BYTES);
            }
        }
    }
}
