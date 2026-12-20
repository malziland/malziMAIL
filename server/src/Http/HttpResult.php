<?php

declare(strict_types=1);

namespace Malzimail\Http;

final readonly class HttpResult
{
    public function __construct(public int $status, public string $body)
    {
    }

    public function isSuccess(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /** @return array<mixed> empty when the body is not a JSON object or list */
    public function json(): array
    {
        $data = json_decode($this->body, true);

        return is_array($data) ? $data : [];
    }
}
