<?php

declare(strict_types=1);

namespace Malzimail\Http;

final readonly class Request
{
    /**
     * @param array<mixed> $query
     * @param array<mixed> $form
     * @param array<mixed> $cookies
     * @param array<mixed> $server same keys as $_SERVER
     */
    public function __construct(
        private array $query,
        private array $form,
        private array $cookies,
        private array $server,
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self($_GET, $_POST, $_COOKIE, $_SERVER);
    }

    public function method(): string
    {
        return $this->server('REQUEST_METHOD');
    }

    public function isPost(): bool
    {
        return $this->method() === 'POST';
    }

    public function path(): string
    {
        $path = parse_url($this->server('REQUEST_URI'), PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : '/';
    }

    public function query(string $name): string
    {
        return self::text($this->query, $name);
    }

    public function form(string $name): string
    {
        return self::text($this->form, $name);
    }

    /** @return array<string, string> every text of the submitted form */
    public function texts(): array
    {
        $texts = [];
        foreach (array_keys($this->form) as $name) {
            $texts[(string) $name] = $this->form((string) $name);
        }

        return $texts;
    }

    public function cookie(string $name): string
    {
        return self::text($this->cookies, $name);
    }

    /** Passwords are taken over exactly as typed, without trimming. */
    public function password(string $name): string
    {
        $value = $this->form[$name] ?? '';

        return is_string($value) ? $value : '';
    }

    public function header(string $name): string
    {
        return $this->server('HTTP_' . strtoupper(str_replace('-', '_', $name)));
    }

    public function ip(): string
    {
        return $this->server('REMOTE_ADDR');
    }

    public function isHttps(): bool
    {
        $https = strtolower($this->server('HTTPS'));

        return ($https !== '' && $https !== 'off') || $this->server('SERVER_PORT') === '443';
    }

    public function isLocal(): bool
    {
        return in_array($this->ip(), ['127.0.0.1', '::1'], true);
    }

    public function origin(): string
    {
        return ($this->isHttps() ? 'https://' : 'http://') . $this->header('host');
    }

    /** CSRF guard: a given Origin or Referer has to be our own site. */
    public function isSameOrigin(): bool
    {
        $source = $this->header('origin');
        if ($source === '') {
            $source = $this->header('referer');
        }
        if ($source === '') {
            return true;
        }
        $parts = parse_url($source);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return $parts['scheme'] . '://' . $parts['host'] . $port === $this->origin();
    }

    /** @param array<mixed> $values */
    private static function text(array $values, string $name): string
    {
        $value = $values[$name] ?? '';

        // Broken characters count as not filled in, the database would refuse them.
        return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    private function server(string $name): string
    {
        $value = $this->server[$name] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }
}
